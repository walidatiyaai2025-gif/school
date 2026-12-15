#!/usr/bin/env bash
# GitHub Android emulator end-to-end Release process startup regression.
# Runs from repo root, as one shell command inside android-emulator-runner.
set -euo pipefail
cd "$(dirname "$0")/../.."
package="com.fiftysols.schoolpdf"
activity="$package/.MainActivity"
failures=0
# A stalled emulator/ADB transport must fail explicitly rather than hold CI
# until the whole job deadline. Do not turn a timeout into a passing check.
adb_bounded() {
  local deadline="$1" rc
  shift
  printf '[startup] adb %s (deadline %ss)\n' "$*" "$deadline" >&2
  if timeout --kill-after=10s "${deadline}s" adb "$@"; then
    return 0
  else
    rc=$?
    echo "::error::ADB command failed (exit $rc): adb $*" >&2
    return "$rc"
  fi
}
version="$(awk '/^version: / {print $2; exit}' mobile/pubspec.yaml)"
[[ "$version" =~ ^[0-9]+\.[0-9]+\.[0-9]+\+[0-9]+$ ]] || { echo "::error::Invalid mobile version: $version"; exit 1; }
version="${version/+/-build}"
for variant in NoAds PlayLike; do
  apk="mobile/dist/SchoolPDF-v${version}-${variant}-QA-Release.apk"
  test -s "$apk" || { echo "::error::Expected release APK missing: $apk"; exit 1; }
  echo "::group::Android QA Release startup: $variant"
  adb_bounded 180 install -r "$apk"
  adb_bounded 60 shell pm clear "$package" >/dev/null
  for cycle in 1 2; do
    echo "[startup] variant=$variant cycle=$cycle force-stop and launch"
    adb_bounded 45 shell am force-stop "$package"
    adb_bounded 30 logcat -c
    output="schoolpdf-release-${variant,,}-cycle-${cycle}.log"
    if ! adb_bounded 90 shell am start -W -n "$activity"; then
      echo "::error::Activity launch failed for $variant on cycle $cycle"
      failures=$((failures + 1))
    fi
    sleep 15
    adb_bounded 45 logcat -d -v time > "$output"
    if ! adb_bounded 30 shell pidof "$package" >/dev/null; then
      echo "::error::Release process not alive for $variant cycle $cycle"
      failures=$((failures + 1))
    fi
    # Save enough context to distinguish native crash from Dart/unhandled/plugin startup.
    if grep -Eq 'FATAL EXCEPTION|Fatal signal [0-9]+|Dart Unhandled Exception|NoClassDefFoundError|ClassNotFoundException' "$output"; then
      echo "::warning::Potential fatal exception or class-loading error in $output"
      grep -n -A 16 -B 3 -E 'FATAL EXCEPTION|Fatal signal [0-9]+|Dart Unhandled Exception|NoClassDefFoundError|ClassNotFoundException' "$output" | head -n 90 || true
    fi
    if grep -F -q 'Process: com.fiftysols.schoolpdf' "$output"; then
      echo "::error::AndroidRuntime fatal process traceback for $variant cycle $cycle"
      failures=$((failures + 1))
    fi
    echo "Release process checked; variant=$variant cycle=$cycle log=$output"
  done
  echo "::endgroup::"
done
if (( failures > 0 )); then
  echo "::error::School PDF Release startup checks failed ($failures); inspect uploaded logcat evidence."
  exit 1
fi
echo "Release startup passed in both ad-disabled and Play-like variants across two cold starts each."
