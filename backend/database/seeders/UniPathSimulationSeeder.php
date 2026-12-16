<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/** Synthetic campus fixtures only; these values are not surveyed campus data. */
class UniPathSimulationSeeder extends Seeder
{
    private const BUSINESS_TABLES = [
        'users', 'study_programs', 'classes', 'student_profiles', 'lecturer_profiles', 'subjects',
        'academic_periods', 'buildings', 'floors', 'rooms', 'navigation_nodes', 'navigation_edges',
        'qr_checkpoints', 'room_policies', 'class_schedules', 'schedule_exceptions', 'room_closures',
        'reservations', 'report_categories', 'facilities', 'facility_reports', 'report_attachments',
        'report_status_histories',
    ];

    /**
     * Seed deterministic simulation fixtures and random QR checkpoint tokens.
     * Raw QR tokens are written only to a private local manifest; only SHA-256
     * hashes are persisted in the database. Tokens are never logged or echoed.
     */
    public function run(): void
    {
        $this->assertAllowedEnvironment();
        $password = $this->simulationPassword();
        $connection = DB::connection();
        $this->assertAllowedDatabase($connection);

        $createdFiles = [];

        try {
            $connection->transaction(function () use ($password, &$createdFiles): void {
                $this->assertEmptyBusinessTables();

                $now = now();
                $passwordHash = Hash::make($password);

                DB::table('study_programs')->insert([
                    'code' => 'SIM-IF', 'name' => 'Program Studi Simulasi',
                    'created_at' => $now, 'updated_at' => $now,
                ]);
                $programId = (int) DB::table('study_programs')->where('code', 'SIM-IF')->value('id');

                DB::table('classes')->insert([
                    'study_program_id' => $programId, 'code' => 'SIM-IF-26', 'name' => 'Kelas Simulasi 2026',
                    'created_at' => $now, 'updated_at' => $now,
                ]);
                $classId = (int) DB::table('classes')->where(['study_program_id' => $programId, 'code' => 'SIM-IF-26'])->value('id');

                foreach ([['SIM-MAT', 'Mata Kuliah Simulasi A'], ['SIM-ALG', 'Mata Kuliah Simulasi B']] as [$code, $name]) {
                    DB::table('subjects')->insert([
                        'code' => $code, 'name' => $name, 'study_program_id' => $programId,
                        'created_at' => $now, 'updated_at' => $now,
                    ]);
                }

                $adminId = DB::table('users')->insertGetId([
                    'role' => 'admin', 'login_id' => 'SIM-ADMIN', 'name' => 'Admin Simulasi',
                    'password' => $passwordHash, 'email' => null, 'is_active' => true,
                    'created_at' => $now, 'updated_at' => $now,
                ]);

                $studentUserIds = [];
                for ($i = 1; $i <= 30; $i++) {
                    $userId = DB::table('users')->insertGetId([
                        'role' => 'student', 'login_id' => sprintf('SIM-S-%03d', $i),
                        'name' => sprintf('Mahasiswa Simulasi %02d', $i), 'password' => $passwordHash,
                        'email' => null, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
                    ]);
                    $studentUserIds[] = $userId;
                    DB::table('student_profiles')->insert([
                        'user_id' => $userId, 'study_program_id' => $programId, 'class_id' => $classId,
                        'created_at' => $now, 'updated_at' => $now,
                    ]);
                }

                $lecturerProfileIds = [];
                for ($i = 1; $i <= 5; $i++) {
                    $userId = DB::table('users')->insertGetId([
                        'role' => 'lecturer', 'login_id' => sprintf('SIM-L-%02d', $i),
                        'name' => sprintf('Dosen Simulasi %02d', $i), 'password' => $passwordHash,
                        'email' => null, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
                    ]);
                    $lecturerProfileIds[] = DB::table('lecturer_profiles')->insertGetId([
                        'user_id' => $userId, 'study_program_id' => $programId,
                        'created_at' => $now, 'updated_at' => $now,
                    ]);
                }

                DB::table('academic_periods')->insert([
                    'code' => 'SIM-2026-1', 'name' => 'Periode Akademik Simulasi',
                    'start_date' => '2026-08-01', 'end_date' => '2027-01-31', 'is_active' => false,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
                $periodId = (int) DB::table('academic_periods')->where('code', 'SIM-2026-1')->value('id');

                $buildingId = DB::table('buildings')->insertGetId([
                    'code' => 'SIM-BLD-A', 'name' => 'Gedung Simulasi A',
                    'description' => 'Data dan koordinat simulasi; bukan hasil survei lapangan.',
                    'latitude' => 0, 'longitude' => 0, 'status' => 'draft', 'graph_version' => 1,
                    'created_at' => $now, 'updated_at' => $now,
                ]);

                $floorIds = [];
                foreach ([1, 2] as $number) {
                    $floorplanPath = sprintf('simulation/floorplans/v2/floor-%d.svg', $number);
                    $floorplanSource = base_path(sprintf('../design/floor-plans/simulation/v2/floor-%d.svg', $number));
                    $floorplanContents = @file_get_contents($floorplanSource);
                    if (! is_string($floorplanContents)) {
                        throw new RuntimeException('Unable to read a required simulation floorplan asset.');
                    }

                    $this->writePrivateFile($floorplanPath, $floorplanContents, $createdFiles);
                    $floorIds[] = DB::table('floors')->insertGetId([
                        'building_id' => $buildingId, 'floor_number' => $number,
                        'label' => "Lantai Simulasi $number", 'floorplan_path' => $floorplanPath,
                        'width_m' => '70.000', 'height_m' => '46.667', 'is_active' => true,
                        'created_at' => $now, 'updated_at' => $now,
                    ]);
                }

                $categoryNames = [
                    'AC/ventilasi', 'Proyektor', 'Komputer', 'Meja/kursi',
                    'Listrik/lampu', 'Toilet/sanitasi', 'Kerusakan bangunan', 'Keamanan fasilitas',
                ];
                $categoryIds = [];
                foreach ($categoryNames as $index => $categoryName) {
                    $categoryIds[] = DB::table('report_categories')->insertGetId([
                        'code' => sprintf('SIM-CAT-%02d', $index + 1), 'name' => $categoryName,
                        'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
                    ]);
                }

                $roomIds = [];
                $nodesByFloor = [[], []];
                $qrTokens = [];
                $issuedQrHashes = [];

                $roomFixtures = [
                    ['FTK-001', 'Ruang Multimedia', 'other'],
                    ['FTK-002', 'Laboratorium Komputer', 'laboratory'],
                    ['FTK-003', 'Ruang Kelas A', 'classroom'],
                    ['FTK-004', 'Ruang Praktikum', 'laboratory'],
                    ['FTK-005', 'Ruang Kelas B', 'classroom'],
                    ['FTK-006', 'Ruang Dosen', 'lecturer'],
                    ['FTK-007', 'Ruang Kelas C', 'classroom'],
                    ['FTK-008', 'Laboratorium Jaringan', 'laboratory'],
                    ['FTK-009', 'Ruang Seminar', 'classroom'],
                    ['FTK-010', 'Ruang Kelas D', 'classroom'],
                    ['FTK-011', 'Laboratorium Multimedia', 'laboratory'],
                    ['FTK-012', 'Ruang Diskusi', 'other'],
                ];

                foreach ($roomFixtures as $index => [$roomCode, $roomName, $roomType]) {
                    $number = $index + 1;
                    $floorIndex = $number <= 6 ? 0 : 1;
                    $floorId = $floorIds[$floorIndex];
                    $roomId = DB::table('rooms')->insertGetId([
                        'floor_id' => $floorId, 'code' => $roomCode,
                        'name' => $roomName, 'room_type' => $roomType, 'capacity' => null,
                        'operational_status' => 'open',
                        'description' => 'Data simulasi; nama usulan, bukan inventaris resmi UNP.', 'is_active' => true,
                        'created_at' => $now, 'updated_at' => $now,
                    ]);
                    $roomIds[] = $roomId;

                    DB::table('room_policies')->insert([
                        'room_id' => $roomId, 'reservable' => false, 'allowed_purposes' => json_encode([], JSON_THROW_ON_ERROR),
                        'buffer_minutes' => 0, 'created_at' => $now, 'updated_at' => $now,
                    ]);

                    $nodeCode = sprintf('SIM-N-%02d', $number);
                    $nodeId = DB::table('navigation_nodes')->insertGetId([
                        'floor_id' => $floorId, 'room_id' => $roomId, 'code' => $nodeCode,
                        'name' => $roomName, 'node_type' => 'room',
                        'x_normalized' => (($number - 1) % 6 + 1) / 7, 'y_normalized' => 0.5,
                        'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
                    ]);
                    $nodesByFloor[$floorIndex][] = $nodeId;

                    $qr = $this->generateUniqueQrToken($issuedQrHashes);
                    DB::table('qr_checkpoints')->insert([
                        'node_id' => $nodeId, 'code_hash' => $qr['hash'],
                        'label' => "QR Simulasi $number", 'is_active' => true,
                        'created_at' => $now, 'updated_at' => $now,
                    ]);
                    $qrTokens[$nodeCode] = $qr['token'];

                    if ($number === 1 || $number === 7) {
                        DB::table('facilities')->insert([
                            'room_id' => $roomId, 'node_id' => null, 'code' => sprintf('SIM-F-%02d', $number),
                            'name' => "Fasilitas Simulasi $number", 'facility_type' => 'furniture',
                            'tracking_mode' => 'unit', 'quantity' => 1, 'condition_status' => 'unknown',
                            'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
                        ]);
                    }
                }

                $corridorNodeIds = [];
                $stairNodeIds = [];
                foreach ([0 => 1, 1 => 2] as $floorIndex => $floorNumber) {
                    foreach (['W' => 0.36, 'M' => 0.50, 'E' => 0.64] as $suffix => $x) {
                        $corridorNodeIds[$floorIndex][$suffix] = DB::table('navigation_nodes')->insertGetId([
                            'floor_id' => $floorIds[$floorIndex], 'room_id' => null,
                            'code' => sprintf('SIM-C-L%d-%s', $floorNumber, $suffix),
                            'name' => $suffix === 'M' ? 'Simpang Tengah Simulasi' : 'Simpang Koridor Simulasi',
                            'node_type' => 'corridor', 'x_normalized' => $x, 'y_normalized' => 0.5,
                            'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
                        ]);
                    }

                    foreach (['A' => 0.36, 'B' => 0.64] as $suffix => $x) {
                        $stairNodeIds[$floorIndex][$suffix] = DB::table('navigation_nodes')->insertGetId([
                            'floor_id' => $floorIds[$floorIndex], 'room_id' => null,
                            'code' => sprintf('SIM-S-L%d-%s', $floorNumber, $suffix),
                            'name' => "Landing Tangga $suffix Simulasi Lantai $floorNumber",
                            'node_type' => 'stairs', 'x_normalized' => $x, 'y_normalized' => 0.42,
                            'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
                        ]);
                    }
                }

                // Room nodes remain the stable destination/QR identities. New
                // corridor junctions split the physical centerline around the
                // stair access points without drawing routes through rooms.
                foreach ($nodesByFloor as $floorIndex => $roomNodes) {
                    $spine = [
                        $roomNodes[0], $roomNodes[1], $corridorNodeIds[$floorIndex]['W'],
                        $roomNodes[2], $corridorNodeIds[$floorIndex]['M'], $roomNodes[3],
                        $corridorNodeIds[$floorIndex]['E'], $roomNodes[4], $roomNodes[5],
                    ];
                    $xByNode = [];
                    foreach ($roomNodes as $index => $nodeId) {
                        $xByNode[$nodeId] = ($index + 1) / 7;
                    }
                    $xByNode[$corridorNodeIds[$floorIndex]['W']] = 0.36;
                    $xByNode[$corridorNodeIds[$floorIndex]['M']] = 0.50;
                    $xByNode[$corridorNodeIds[$floorIndex]['E']] = 0.64;

                    for ($index = 0; $index < count($spine) - 1; $index++) {
                        DB::table('navigation_edges')->insert([
                            'source_node_id' => $spine[$index], 'target_node_id' => $spine[$index + 1],
                            'distance_meters' => abs($xByNode[$spine[$index + 1]] - $xByNode[$spine[$index]]) * 70,
                            'connection_type' => 'corridor', 'is_bidirectional' => true,
                            'distance_source' => 'manual', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
                        ]);
                    }

                    foreach (['A' => 'W', 'B' => 'E'] as $stair => $junction) {
                        DB::table('navigation_edges')->insert([
                            'source_node_id' => $corridorNodeIds[$floorIndex][$junction],
                            'target_node_id' => $stairNodeIds[$floorIndex][$stair],
                            'distance_meters' => 0.08 * 46.667,
                            'connection_type' => 'corridor', 'is_bidirectional' => true,
                            'distance_source' => 'manual', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
                        ]);
                    }
                }

                foreach (['A', 'B'] as $stair) {
                    DB::table('navigation_edges')->insert([
                        'source_node_id' => $stairNodeIds[0][$stair], 'target_node_id' => $stairNodeIds[1][$stair],
                        'distance_meters' => 8, 'connection_type' => 'stairs', 'is_bidirectional' => true,
                        'distance_source' => 'manual', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
                    ]);
                }

                foreach ([
                    'FRONT' => ['x' => 0.50, 'y' => 0.14, 'name' => 'Pintu Depan Simulasi', 'target' => $corridorNodeIds[0]['M'], 'weight' => 0.36 * 46.667],
                    'BACK' => ['x' => 0.50, 'y' => 0.86, 'name' => 'Pintu Belakang Simulasi', 'target' => $corridorNodeIds[0]['M'], 'weight' => 0.36 * 46.667],
                    'WEST' => ['x' => 0.08, 'y' => 0.50, 'name' => 'Pintu Samping Barat Simulasi', 'target' => $nodesByFloor[0][0], 'weight' => (1 / 7 - 0.08) * 70],
                    'EAST' => ['x' => 0.92, 'y' => 0.50, 'name' => 'Pintu Samping Timur Simulasi', 'target' => $nodesByFloor[0][5], 'weight' => (0.92 - 6 / 7) * 70],
                ] as $suffix => $entrance) {
                    $nodeId = DB::table('navigation_nodes')->insertGetId([
                        'floor_id' => $floorIds[0], 'room_id' => null, 'code' => "SIM-E-L1-$suffix",
                        'name' => $entrance['name'], 'node_type' => 'entrance',
                        'x_normalized' => $entrance['x'], 'y_normalized' => $entrance['y'],
                        'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
                    ]);
                    DB::table('navigation_edges')->insert([
                        'source_node_id' => $nodeId, 'target_node_id' => $entrance['target'],
                        'distance_meters' => $entrance['weight'], 'connection_type' => 'entrance',
                        'is_bidirectional' => true, 'distance_source' => 'manual', 'is_active' => true,
                        'created_at' => $now, 'updated_at' => $now,
                    ]);
                }

                // Raw QR values are private fixture data, never written to logs or console output.
                $this->writePrivateFile(
                    'simulation/qr/checkpoints.json',
                    json_encode(['simulation_only' => true, 'tokens_by_node_code' => $qrTokens], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR),
                    $createdFiles,
                );
                unset($qrTokens);

                $subjectIds = DB::table('subjects')->whereIn('code', ['SIM-MAT', 'SIM-ALG'])->orderBy('code')->pluck('id')->all();
                $scheduleIds = [];
                foreach ([
                    ['day' => 1, 'start' => '08:00:00', 'end' => '10:00:00', 'room' => $roomIds[0], 'subject' => $subjectIds[0], 'lecturer' => $lecturerProfileIds[0]],
                    ['day' => 3, 'start' => '10:00:00', 'end' => '12:00:00', 'room' => $roomIds[1], 'subject' => $subjectIds[1], 'lecturer' => $lecturerProfileIds[1]],
                    ['day' => 5, 'start' => '13:00:00', 'end' => '15:00:00', 'room' => $roomIds[6], 'subject' => $subjectIds[0], 'lecturer' => $lecturerProfileIds[2]],
                ] as $fixture) {
                    $scheduleIds[] = DB::table('class_schedules')->insertGetId([
                        'academic_period_id' => $periodId, 'subject_id' => $fixture['subject'], 'class_id' => $classId,
                        'lecturer_profile_id' => $fixture['lecturer'], 'room_id' => $fixture['room'],
                        'day_of_week' => $fixture['day'], 'start_time' => $fixture['start'], 'end_time' => $fixture['end'],
                        'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
                    ]);
                }

                DB::table('schedule_exceptions')->insert([
                    'class_schedule_id' => $scheduleIds[0], 'occurrence_date' => '2026-11-23', 'action' => 'cancel',
                    'reason' => 'Simulasi pembatalan jadwal.', 'created_at' => $now, 'updated_at' => $now,
                ]);
                DB::table('schedule_exceptions')->insert([
                    'class_schedule_id' => $scheduleIds[1], 'occurrence_date' => '2026-11-25', 'action' => 'replace',
                    'replacement_date' => '2026-11-26', 'replacement_start_time' => '10:00:00',
                    'replacement_end_time' => '12:00:00', 'replacement_room_id' => $roomIds[7],
                    'reason' => 'Simulasi pindah ruang dan waktu.', 'created_at' => $now, 'updated_at' => $now,
                ]);

                // Keep historical records cancelled while all unapproved booking policies remain disabled.
                foreach ([8, 9, 10] as $monthOffset => $month) {
                    $start = Carbon::parse(sprintf('2026-%02d-15 09:00:00', $month));
                    DB::table('reservations')->insert([
                        'user_id' => $studentUserIds[$monthOffset], 'room_id' => $roomIds[4], 'purpose' => 'study_group',
                        'subject_id' => $subjectIds[0], 'class_id' => $classId, 'participant_count' => 4,
                        'starts_at' => $start->toDateTimeString(), 'ends_at' => $start->copy()->addHour()->toDateTimeString(),
                        'status' => 'cancelled', 'cancelled_at' => $start->copy()->subDay()->toDateTimeString(),
                        'cancelled_by_user_id' => $studentUserIds[$monthOffset],
                        'cancellation_reason' => 'Data reservasi historis simulasi.',
                        'created_at' => $start->copy()->subDays(7), 'updated_at' => $now,
                    ]);
                }

                $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/pZsAAAAASUVORK5CYII=', true);
                if ($png === false) {
                    throw new RuntimeException('Invalid built-in synthetic image fixture.');
                }

                $statuses = ['pending_verification', 'verified', 'in_repair', 'completed', 'rejected', 'verified', 'completed', 'pending_verification'];
                foreach ($categoryNames as $index => $categoryName) {
                    $reportDate = Carbon::parse('2026-09-01 09:00:00')->addDays($index * 10);
                    $status = $statuses[$index];
                    $roomIndex = $index % count($roomIds);
                    $facilityId = in_array($index, [0, 2], true)
                        ? DB::table('facilities')->where('room_id', $roomIds[$roomIndex])->value('id')
                        : null;
                    $reportId = DB::table('facility_reports')->insertGetId([
                        'public_id' => (string) Str::uuid(),
                        'reporter_user_id' => $studentUserIds[$index], 'room_id' => $roomIds[$roomIndex],
                        'node_id' => null, 'facility_id' => $facilityId, 'report_category_id' => $categoryIds[$index],
                        'title' => "Laporan Simulasi: $categoryName",
                        'description' => 'Laporan fiktif untuk demonstrasi, bukan kondisi fasilitas nyata.',
                        'status' => $status, 'urgency' => $status === 'pending_verification' ? null : 'normal',
                        'rejection_reason' => $status === 'rejected' ? 'Contoh alasan penolakan simulasi.' : null,
                        'resolution_note' => $status === 'completed' ? 'Contoh catatan penyelesaian simulasi.' : null,
                        'verified_by_user_id' => $status === 'pending_verification' ? null : $adminId,
                        'resolved_at' => in_array($status, ['completed', 'rejected'], true) ? $reportDate->copy()->addDay() : null,
                        'created_at' => $reportDate, 'updated_at' => $reportDate->copy()->addDays(2),
                    ]);

                    $attachmentPath = sprintf('simulation/reports/%02d-initial.png', $index + 1);
                    $this->writePrivateFile($attachmentPath, $png, $createdFiles);
                    DB::table('report_attachments')->insert([
                        'facility_report_id' => $reportId, 'uploaded_by_user_id' => $studentUserIds[$index],
                        'attachment_type' => 'initial', 'storage_path' => $attachmentPath,
                        'original_name' => 'bukti-simulasi.png', 'mime_type' => 'image/png',
                        'size_bytes' => strlen($png), 'created_at' => $reportDate,
                    ]);

                    DB::table('report_status_histories')->insert([
                        'facility_report_id' => $reportId, 'actor_user_id' => $studentUserIds[$index],
                        'from_status' => null, 'to_status' => 'pending_verification',
                        'note' => 'Laporan simulasi dibuat.', 'changed_at' => $reportDate,
                    ]);
                    if ($status !== 'pending_verification') {
                        DB::table('report_status_histories')->insert([
                            'facility_report_id' => $reportId, 'actor_user_id' => $adminId,
                            'from_status' => 'pending_verification', 'to_status' => $status,
                            'note' => 'Perubahan status simulasi.', 'changed_at' => $reportDate->copy()->addDay(),
                        ]);
                    }
                }
            });
        } catch (Throwable $exception) {
            $cleanupFailures = $this->removeCreatedFiles($createdFiles);
            if ($cleanupFailures !== []) {
                throw new RuntimeException(
                    'Seeding transaction rolled back, but cleanup failed for '.count($cleanupFailures).' newly created private file(s).',
                    previous: $exception,
                );
            }

            throw $exception;
        }
    }

    private function assertAllowedEnvironment(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Simulation fixtures may only be seeded in local/testing environments.');
        }
    }

    private function simulationPassword(): string
    {
        // This must come from the process environment passed to PHP CLI. Laravel's
        // env() helper may prefer an empty/stale $_SERVER or $_ENV adapter value.
        $password = getenv('UNIPATH_SIMULATION_PASSWORD');
        // Laravel's default bcrypt driver silently ignores bytes beyond 72.
        if (! is_string($password) || strlen($password) < 12 || strlen($password) > 72 || trim($password) === '') {
            throw new RuntimeException('UNIPATH_SIMULATION_PASSWORD must be a valid 12–72 byte local value.');
        }

        return $password;
    }

    private function assertAllowedDatabase($connection): void
    {
        $driver = $connection->getDriverName();
        $isAllowedMySql = $driver === 'mysql'
            && $connection->getDatabaseName() === 'unipath_db'
            && $connection->getConfig('host') === '127.0.0.1'
            && (int) $connection->getConfig('port') === 3306;
        $isIsolatedSqliteTest = $driver === 'sqlite' && app()->environment('testing');

        if (! $isAllowedMySql && ! $isIsolatedSqliteTest) {
            throw new RuntimeException('Simulation fixtures may only be seeded into unipath_db or isolated SQLite tests.');
        }
    }

    private function assertEmptyBusinessTables(): void
    {
        foreach (self::BUSINESS_TABLES as $table) {
            if (! DB::getSchemaBuilder()->hasTable($table)) {
                throw new RuntimeException("Required business table is missing: {$table}.");
            }

            if (DB::table($table)->exists()) {
                throw new RuntimeException("Simulation seeder requires empty business tables; found existing data in {$table}.");
            }
        }
    }

    /** @param array<string, true> $issuedHashes @return array{token: string, hash: string} */
    private function generateUniqueQrToken(array &$issuedHashes): array
    {
        for ($attempt = 0; $attempt < 8; $attempt++) {
            $token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
            $hash = hash('sha256', $token);

            if (isset($issuedHashes[$hash]) || DB::table('qr_checkpoints')->where('code_hash', $hash)->exists()) {
                unset($token);

                continue;
            }

            $issuedHashes[$hash] = true;

            return ['token' => $token, 'hash' => $hash];
        }

        throw new RuntimeException('Unable to generate a unique random QR checkpoint token.');
    }

    /**
     * Write without overwriting. Exclusive file creation ensures cleanup only
     * ever targets files created by this seeder invocation.
     *
     * @param  list<string>  $createdFiles
     */
    private function writePrivateFile(string $relativePath, string $contents, array &$createdFiles): void
    {
        $disk = Storage::disk('local');
        $root = rtrim($disk->path(''), DIRECTORY_SEPARATOR);
        $target = $disk->path($relativePath);
        $prefix = $root.DIRECTORY_SEPARATOR;

        if (! str_starts_with(strtolower($target), strtolower($prefix))) {
            throw new RuntimeException('Private simulation fixture path is outside the local storage root.');
        }

        $directory = dirname($target);
        if (! is_dir($directory) && ! @mkdir($directory, 0700, true) && ! is_dir($directory)) {
            throw new RuntimeException('Unable to create a private simulation fixture directory.');
        }

        $handle = @fopen($target, 'x+b');
        if ($handle === false) {
            throw new RuntimeException('Private simulation fixture path already exists or cannot be created.');
        }
        $createdFiles[] = $relativePath;

        try {
            $offset = 0;
            $length = strlen($contents);
            while ($offset < $length) {
                $written = fwrite($handle, substr($contents, $offset));
                if ($written === false || $written === 0) {
                    throw new RuntimeException('Unable to write a private simulation fixture file.');
                }
                $offset += $written;
            }

            if (! fflush($handle)) {
                throw new RuntimeException('Unable to flush a private simulation fixture file.');
            }
        } finally {
            fclose($handle);
        }
    }

    /** @param list<string> $createdFiles @return list<string> */
    private function removeCreatedFiles(array $createdFiles): array
    {
        $disk = Storage::disk('local');
        $failures = [];

        foreach (array_reverse($createdFiles) as $relativePath) {
            $path = $disk->path($relativePath);
            if (is_file($path) && ! @unlink($path)) {
                $failures[] = $relativePath;
            }
        }

        return $failures;
    }
}
