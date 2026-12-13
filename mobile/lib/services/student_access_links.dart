import 'dart:async';
import 'package:flutter/services.dart';

/// Handles one-use access links explicitly opened from the teacher's
/// personalized Web/App choice page. The token is never stored in URLs here.
class StudentAccessLinks {
  StudentAccessLinks._();
  static const channel = MethodChannel('com.fiftysols.schoolpdf/student_access');
  static final events = StreamController<String>.broadcast();
  static bool _initialized = false;

  static bool isValidToken(String? token) =>
      token != null && RegExp(r'^[a-f0-9]{64}$').hasMatch(token);

  static Future<String?> initialize() async {
    if (!_initialized) {
      _initialized = true;
      channel.setMethodCallHandler((call) async {
        if (call.method == 'onStudentAccess' &&
            call.arguments is String &&
            isValidToken(call.arguments as String)) {
          events.add(call.arguments as String);
        }
      });
    }
    final token = await channel.invokeMethod<String>('initialStudentAccess');
    return isValidToken(token) ? token : null;
  }
}
