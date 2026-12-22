class AuthUser {
  const AuthUser({
    required this.id,
    required this.role,
    required this.loginId,
    required this.name,
    this.isDemo = false,
    this.program,
    this.className,
  });

  final bool isDemo;
  final String id;
  final String role;
  final String loginId;
  final String name;
  final String? program;
  final String? className;

  bool get isStudent => role == 'student';
  bool get isLecturer => role == 'lecturer';

  factory AuthUser.fromJson(Map<String, dynamic> json) {
    final role = json['role'];
    if (role != 'student' && role != 'lecturer') {
      throw const FormatException(
        'Role pengguna tidak didukung aplikasi mobile.',
      );
    }

    return AuthUser(
      isDemo: json['exhibition_demo'] == true,
      id: _requiredString(json, 'id'),
      role: role as String,
      loginId: _requiredString(json, 'login_id'),
      name: _requiredString(json, 'name'),
      program: json['program'] as String?,
      className: json['class'] as String?,
    );
  }

  static String _requiredString(Map<String, dynamic> json, String key) {
    final value = json[key];
    if (value is! String || value.isEmpty) {
      throw FormatException('Field profil $key tidak tersedia.');
    }
    return value;
  }
}
