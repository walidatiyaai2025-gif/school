import 'package:flutter_test/flutter_test.dart';
import 'package:school_pdf/services/student_access_links.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  test('Only 64-character lowercase random access tokens are accepted', () {
    const good =
        '0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef';
    expect(StudentAccessLinks.isValidToken(good), isTrue);
    expect(StudentAccessLinks.isValidToken(null), isFalse);
    expect(StudentAccessLinks.isValidToken(''), isFalse);
    expect(StudentAccessLinks.isValidToken(good.substring(0, 63)), isFalse);
    expect(StudentAccessLinks.isValidToken(good.toUpperCase()), isFalse);
    expect(StudentAccessLinks.isValidToken('../' + good), isFalse);
    expect(StudentAccessLinks.isValidToken('schoolpdf://homework/access/$good'),
        isFalse);
  });

  test('Accept a validated cold-launch token from Android/iOS native bridge', () async {
    const good =
        'abcdef0123456789abcdef0123456789abcdef0123456789abcdef0123456789';
    final messenger =
        TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger;
    messenger.setMockMethodCallHandler(StudentAccessLinks.channel,
        (call) async {
      if (call.method == 'initialStudentAccess') return good;
      return null;
    });
    expect(await StudentAccessLinks.initialize(), good);
    messenger.setMockMethodCallHandler(StudentAccessLinks.channel, null);
  });
}
