import 'package:flutter/material.dart';
import '../core/language_catalog.dart';
import '../core/strings.dart';
import '../data/app_store.dart';
import '../services/notifications_service.dart';

/// Language chooser used during onboarding and after sign-in.
class LanguageToggle extends StatelessWidget {
  const LanguageToggle({super.key, required this.store, this.onChanged, this.notifications});
  final AppStore store;
  final VoidCallback? onChanged;
  final NotificationService? notifications;

  Future<void> _choose(BuildContext context) async {
    final selected = await showModalBottomSheet<String>(
      context: context, isScrollControlled: true, showDragHandle: true,
      builder: (sheet) => SafeArea(
        child: SizedBox(height: (MediaQuery.sizeOf(sheet).height * .72)
          .clamp(270.0, 540.0).toDouble(),
          child: Column(children: [
            Padding(padding: const EdgeInsets.all(12),
              child: Text(S(store.settings.english).t('اختر اللغة', 'Choose language'),
                style: Theme.of(sheet).textTheme.titleLarge)),
            Expanded(child: GridView.builder(
              key: const Key('language-compact-grid'),
              padding: const EdgeInsets.fromLTRB(12, 0, 12, 12),
              gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
                crossAxisCount: 2,
                mainAxisExtent: 55,
                crossAxisSpacing: 8,
                mainAxisSpacing: 6,
              ),
              itemCount: 1 + LanguageCatalog.codes.length,
              itemBuilder: (context, index) {
                final code = index == 0 ? 'auto'
                  : LanguageCatalog.codes[index - 1];
                final selected = store.settings.languageCode == code;
                return Material(
                  color: selected ? const Color(0xFFE8F1FF) : Colors.white,
                  borderRadius: BorderRadius.circular(12),
                  child: InkWell(
                    key: Key('language-$code'),
                    borderRadius: BorderRadius.circular(12),
                    onTap: () => Navigator.pop(sheet, code),
                    child: Padding(
                      padding: const EdgeInsets.symmetric(horizontal: 9),
                      child: Row(children: [
                        Expanded(child: Text(
                          LanguageCatalog.names[code] ?? code,
                          maxLines: 2, overflow: TextOverflow.ellipsis,
                          style: TextStyle(
                            fontWeight: selected ? FontWeight.w800
                              : FontWeight.w500))),
                        if (selected) const Icon(Icons.check_circle,
                          color: Colors.green, size: 18),
                      ]),
                    ),
                  ),
                );
              },
            )),
          ]),
        ),
      ),
    );
    if (selected == null || selected == store.settings.languageCode) return;
    store.settings.languageCode = selected;
    await store.saveSettings();
    S.activeLanguageCode = LanguageCatalog.resolved(
      selected, WidgetsBinding.instance.platformDispatcher.locale.toLanguageTag());
    if (notifications != null) {
      try {
        await notifications!.configureReminder(
          enabled: store.settings.notifyReminders,
          time: store.settings.reminderTime,
          english: store.settings.english,
        );
      } catch (_) { /* Never block language switching on notifications. */ }
    }
    onChanged?.call();
  }

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsetsDirectional.only(end: 8),
    child: Tooltip(
      message: S(store.settings.english).t('اختر اللغة', 'Choose language'),
      child: TextButton.icon(
        key: const Key('language-toggle'),
        onPressed: () => _choose(context),
        icon: const Icon(Icons.translate, size: 19),
        // The full language name stays in the tooltip/picker. A compact
        // stable code prevents long names from squeezing the app bar when
        // the ad has already reduced the available viewport.
        label: Text(store.settings.languageCode == 'auto'
          ? 'AUTO' : store.settings.languageCode.toUpperCase(),
          maxLines: 1, overflow: TextOverflow.ellipsis),
      ),
    ),
  );
}
