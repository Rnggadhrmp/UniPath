import 'dart:typed_data';

import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_exception.dart';
import '../../../core/network/api_providers.dart';
import '../../../core/network/multipart_api.dart';
import '../application/auth_controller.dart';
import '../domain/auth_user.dart';

final accountApiProvider = Provider.autoDispose
    .family<StudentAccountApi, AuthUser>(
      (ref, user) => StudentAccountApi(ref, user),
    );
final profileProvider = FutureProvider.autoDispose
    .family<Map<String, dynamic>, AuthUser>((ref, user) async {
      final api = ref.watch(accountApiProvider(user));
      final data = await api.details();
      return data;
    }, retry: (_, _) => null);
final avatarProvider = FutureProvider.autoDispose.family<Uint8List?, AuthUser>((
  ref,
  user,
) async {
  final api = ref.watch(accountApiProvider(user));
  final profile = await ref.watch(profileProvider(user).future);
  if (!ref.mounted || profile['has_photo'] != true) return null;
  return api.photo();
}, retry: (_, _) => null);

class StudentAccountApi {
  StudentAccountApi(this.ref, this.owner);
  final Ref ref;
  final AuthUser owner;
  void check() {
    if (!ref.mounted ||
        !owner.isStudent ||
        !identical(ref.read(authControllerProvider).user, owner)) {
      throw const ApiException(failure: ApiFailure.unauthenticated);
    }
  }

  Future<String> _token() async {
    check();
    final token = await ref.read(tokenStorageProvider).readToken();
    check();
    if (token == null || token.isEmpty) {
      throw const ApiException(failure: ApiFailure.unauthenticated);
    }
    return token;
  }

  Future<Map<String, dynamic>> _send(
    String method,
    String path, [
    Map<String, Object?>? body,
  ]) async {
    final token = await _token();
    check();
    final response = await ref
        .read(jsonApiProvider)
        .request(
          method: method,
          path: 'profile$path',
          bearerToken: token,
          body: body,
        );
    check();
    if (response['success'] != true) {
      throw const ApiException(failure: ApiFailure.unexpected);
    }
    if (path == '/password') {
      await ref.read(authControllerProvider.notifier).passwordChanged(token);
    }
    return response;
  }

  Future<Map<String, dynamic>> details() async {
    final data = (await _send('GET', ''))['data'] as Map<String, dynamic>;
    if (data['login_id'] != owner.loginId) {
      throw const ApiException(failure: ApiFailure.accessDenied);
    }
    return data;
  }

  Future<Uint8List> photo() async {
    final key = await _token();
    check();
    final image = await ref
        .read(binaryApiProvider)
        .getBytes(path: 'profile/photo', bearerToken: key);
    check();
    return image.bytes;
  }

  Future<void> upload(Uint8List bytes, bool png) async {
    final token = await _token();
    check();
    final r = await ref
        .read(apiClientProvider)
        .sendMultipart(
          MultipartUpload(
            path: 'profile/photo',
            bearerToken: token,
            fields: const {},
            bytes: bytes,
            fileName: png ? 'avatar.png' : 'avatar.jpg',
            contentType: png ? 'image/png' : 'image/jpeg',
          ),
        );
    check();
    if (r['success'] != true) {
      throw const ApiException(failure: ApiFailure.unexpected);
    }
  }

  Future<void> remove() async {
    await _send('DELETE', '/photo', {'confirm': true});
  }

  Future<void> contact(String phone) async {
    await _send('PATCH', '/contact', {'phone': phone.isEmpty ? null : phone});
  }

  Future<void> password(
    String current,
    String password,
    String confirmation,
  ) async {
    await _send('PUT', '/password', {
      'current_password': current,
      'password': password,
      'password_confirmation': confirmation,
    });
  }
}
