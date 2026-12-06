import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:unipath/core/network/api_exception.dart';
import 'package:unipath/features/reporting/application/report_providers.dart';
import 'package:unipath/features/reporting/data/report_repository.dart';
import 'package:unipath/features/reporting/domain/report_models.dart';
import 'package:unipath/features/reporting/presentation/reporting_screens.dart';

void main() {
  testWidgets('Riwayat membedakan pemuatan, jaringan gagal, dan hasil kosong', (
    tester,
  ) async {
    final first = Completer<ReportPage>();
    var requests = 0;
    await tester.pumpWidget(
      ProviderScope(
        retry: (_, _) => null,
        overrides: [
          myReportsProvider.overrideWith((ref, page) async {
            if (++requests == 1) return first.future;
            return const ReportPage(items: [], currentPage: 1, lastPage: 1);
          }),
        ],
        child: const MaterialApp(home: MyReportsScreen()),
      ),
    );
    await tester.pump();
    expect(find.bySemanticsLabel('Memuat data…'), findsOneWidget);
    first.completeError(const ApiException(failure: ApiFailure.connection));
    await tester.pumpAndSettle();
    expect(find.textContaining('Periksa jaringan'), findsOneWidget);
    await tester.tap(find.text('Coba lagi'));
    await tester.pumpAndSettle();
    expect(requests, 2);
    expect(find.text('Belum ada laporan yang Anda ajukan.'), findsOneWidget);
  });

  testWidgets('Penolakan akses menutup detail dan lampiran', (tester) async {
    var mediaRequests = 0;
    await tester.pumpWidget(
      ProviderScope(
        retry: (_, _) => null,
        overrides: [
          reportDetailProvider.overrideWith(
            (ref, id) async =>
                throw const ApiException(failure: ApiFailure.accessDenied),
          ),
          reportAttachmentProvider.overrideWith((ref, url) async {
            mediaRequests++;
            throw StateError('fixture');
          }),
        ],
        child: const MaterialApp(
          home: ReportDetailScreen(reportId: 'milik-akun-lain'),
        ),
      ),
    );
    await tester.pumpAndSettle();
    expect(find.textContaining('tidak memiliki akses'), findsOneWidget);
    expect(find.text('Riwayat status'), findsNothing);
    expect(mediaRequests, 0);
  });

  testWidgets('Detail tetap terbaca ketika foto privat tidak tersedia', (
    tester,
  ) async {
    await tester.pumpWidget(
      ProviderScope(
        retry: (_, _) => null,
        overrides: [
          reportDetailProvider.overrideWith(
            (ref, id) async => CampusReport(
              id: id,
              title: 'Judul uji',
              status: 'verified',
              createdAt: DateTime(2026),
              attachments: const [ReportAttachmentInfo(id: 2, url: 'fixture')],
            ),
          ),
          reportAttachmentProvider.overrideWith(
            (ref, url) async =>
                throw const ApiException(failure: ApiFailure.accessDenied),
          ),
        ],
        child: const MaterialApp(home: ReportDetailScreen(reportId: 'uji')),
      ),
    );
    await tester.pumpAndSettle();
    expect(find.text('Judul uji'), findsOneWidget);
    expect(find.text('Foto tidak dapat dimuat'), findsOneWidget);
    expect(
      find.text('Lokasi belum dirinci'),
      findsNothing,
    ); // The date and location share one line.
    expect(find.textContaining('Lokasi belum dirinci'), findsOneWidget);
  });
}
