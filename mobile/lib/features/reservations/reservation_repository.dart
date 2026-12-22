import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/network/api_exception.dart';
import '../../core/network/api_providers.dart';
import '../../core/network/json_api.dart';
import '../../core/storage/token_storage.dart';
import '../auth/application/auth_controller.dart';

typedef Payload = Map<String, dynamic>;
const statuses = {
  'pending': 'Diajukan',
  'reviewing': 'Ditinjau',
  'confirmed': 'Disetujui',
  'rejected': 'Ditolak',
  'cancelled': 'Dibatalkan',
};
const purposes = {
  'study_group': 'Belajar kelompok',
  'meeting': 'Pertemuan',
  'academic': 'Kegiatan akademik',
  'replacement_class': 'Kelas pengganti',
};

class Reservation {
  Reservation(Payload json)
    : id = json['id'].toString(),
      roomId = json['room']?['id']?.toString() ?? '',
      roomName = json['room']?['name'] as String? ?? '',
      building = json['building'] as String? ?? '',
      room = [
        json['room']?['code'],
        json['room']?['name'],
        json['building'],
      ].whereType<String>().join(' · '),
      status = statuses[json['status']] ?? 'Status belum dikenal',
      purpose = purposes[json['purpose']] ?? json['purpose'] as String,
      start = json['starts_at'] as String,
      end = json['ends_at'] as String,
      count = json['participant_count'] as int,
      canCancel = json['can_cancel'] == true,
      history = (json['history'] as List? ?? []).cast<Payload>();
  final String roomId, roomName, building;
  final String id, room, status, purpose, start, end;
  final int count;
  final bool canCancel;
  final List<Payload> history;
}

class ReservationRepository {
  ReservationRepository(this.api, this.tokens);
  final JsonApi api;
  final TokenStorage tokens;
  Future<Payload> _call(
    String path, {
    String method = 'GET',
    Map<String, Object?>? body,
  }) async {
    final token = await tokens.readToken();
    if (token == null || token.isEmpty) {
      throw const ApiException(failure: ApiFailure.unauthenticated);
    }
    return api.request(
      method: method,
      path: '/reservations$path',
      bearerToken: token,
      body: body,
    );
  }

  Future<({List<Reservation> items, int last})> list(int page) async {
    final r = await _call('?page=$page');
    return (
      items: (r['data'] as List).cast<Payload>().map(Reservation.new).toList(),
      last: r['meta']['last_page'] as int,
    );
  }

  Future<Reservation> detail(String id) async =>
      Reservation((await _call('/$id'))['data']);
  Future<List<Payload>> rooms(String date) async =>
      ((await _call('/rooms?date=$date'))['data'] as List).cast<Payload>();
  Future<Reservation> submit(Payload data) async =>
      Reservation((await _call('', method: 'POST', body: data))['data']);
  Future<Reservation> cancel(String id) async =>
      Reservation((await _call('/$id/cancel', method: 'PATCH'))['data']);
}

final reservationRepo = Provider((ref) {
  ref.watch(authControllerProvider);
  return ReservationRepository(
    ref.watch(jsonApiProvider),
    ref.watch(tokenStorageProvider),
  );
});
final reservationsPage = FutureProvider.autoDispose.family(
  (ref, int page) => ref.watch(reservationRepo).list(page),
);
final reservationDetail = FutureProvider.autoDispose.family(
  (ref, String id) => ref.watch(reservationRepo).detail(id),
);
final reservableRooms = FutureProvider.autoDispose.family(
  (ref, String date) => ref.watch(reservationRepo).rooms(date),
);

String reservationError(Object e) {
  if (e is ApiException) {
    if (e.errors.isNotEmpty) return e.errors.values.join('\n');
    if (e.failure == ApiFailure.unauthenticated) {
      return 'Sesi berakhir. Masuk kembali melalui beranda.';
    }
    return switch (e.statusCode) {
      403 => 'Akun tidak memiliki akses reservasi.',
      404 => 'Data reservasi atau ruang tidak ditemukan.',
      409 => 'Status sudah berubah. Periksa kembali detail reservasi.',
      422 => 'Periksa isian dan status terbaru pengajuan.',
      429 => 'Terlalu banyak permintaan. Tunggu sebelum mencoba lagi.',
      _ => 'Permintaan belum dapat diperiksa. Periksa koneksi dan coba lagi.',
    };
  }
  return 'Data reservasi belum dapat ditampilkan.';
}
