<?php

namespace App\Console\Commands;

use App\Models\EventSubmission;
use App\Models\User;
use App\Services\EventModeration;
use App\Services\EventParticipation;
use App\Services\ExhibitionDemo as Demo;
use App\Services\InAppNotifications;
use App\Services\LostFoundMedia;
use App\Services\LostFoundWorkflow;
use Illuminate\Console\Command;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PrepareExhibition extends Command
{
    protected $signature = 'exhibition:prepare {--media=} {--activate} {--disable}';

    protected $description = 'Siapkan ruang demo terisolasi. Aktivasi mengganti generasi demo, tanpa menghapus data.';

    private const TABLES = 'academic_periods buildings class_schedules classes event_activity_log event_registration_settings event_registrations event_submissions events facilities facility_reports floors in_app_notifications lecturer_profiles lost_found_claim_histories lost_found_claims lost_found_item_histories lost_found_items navigation_edges navigation_nodes password_reset_tokens personal_access_tokens qr_checkpoints report_attachments report_categories report_status_histories reservation_decisions reservations room_closures room_policies rooms schedule_exceptions student_profiles student_recovery_codes study_programs subjects users';

    private const REFERENCE = 'academic_periods buildings classes floors navigation_nodes navigation_edges report_categories rooms room_policies study_programs subjects qr_checkpoints';

    public function handle(): int
    {
        throw_unless(Demo::installation() && DB::connection()->getTablePrefix() === '' && DB::selectOne('SELECT DATABASE() db, @@port port')->db === 'unipath_exhibition' && (int) DB::selectOne('SELECT @@port port')->port === 33511, \RuntimeException::class, 'Target pameran tidak cocok.');
        if ($this->option('disable')) {
            File::replace(Demo::marker(), 'off');

            return 0;
        }
        $media = realpath((string) $this->option('media'));
        $passwords = [getenv('UP_VISITOR_SECRET'), getenv('UP_STAFF_SECRET')];
        throw_unless($this->option('activate') && min(array_map('strlen', $passwords)) >= 24 && $passwords[0] !== $passwords[1], \RuntimeException::class, 'Perlu --activate dan dua kredensial baru.');
        foreach (['bag.jpg', 'headphones.jpg', 'poster.webp'] as $file) {
            throw_unless($media && is_file("$media/$file") && getimagesize("$media/$file"), \RuntimeException::class, "Media tidak ada: $file");
        }
        $prefix = 'dx'.bin2hex(random_bytes(6)).'_';
        $this->line("Generasi $prefix");
        $plans = [];
        foreach (DB::table('floors')->whereNotNull('floorplan_path')->pluck('floorplan_path') as $path) {
            throw_unless(preg_match('~^admin-floorplans/[a-zA-Z0-9.-]+$~D', $path) && Storage::disk('local')->exists($path), \RuntimeException::class, 'Periksa denah.');
            $plans[$path] = Storage::disk('local')->get($path);
        }
        $this->schema($prefix);
        Demo::within($prefix, function () use ($plans, $passwords, $media) {
            foreach ($plans as $path => $bytes) {
                throw_unless(Storage::disk('local')->put($path, $bytes), \RuntimeException::class);
            }
            DB::transaction(fn () => $this->seed($passwords, $media));
        });
        File::replace(Demo::marker(), $prefix);
        $this->info('Generasi aktif. Sesi demo sebelumnya tidak berlaku.');

        return 0;
    }

    private function schema(string $prefix): void
    {
        $tables = explode(' ', self::TABLES);
        // Only new tables, never truncate/copy visitor or operational transactions.
        DB::statement('SET SESSION FOREIGN_KEY_CHECKS=0');
        try {
            foreach ($tables as $table) {
                $sql = DB::selectOne("SHOW CREATE TABLE `$table`")->{'Create Table'};
                $sql = str_replace("CREATE TABLE `$table`", "CREATE TABLE `$prefix$table`", $sql);
                $sql = preg_replace_callback('/REFERENCES `([^\x60]+)`/', function ($m) use ($tables, $prefix) {
                    throw_unless(in_array($m[1], $tables, true), \RuntimeException::class, 'Referensi tabel belum dipetakan.');

                    return "REFERENCES `$prefix$m[1]`";
                }, $sql);
                $sql = preg_replace_callback('/CONSTRAINT `([^\x60]+)`/', fn ($m) => "CONSTRAINT `$prefix".substr(hash('sha256', $table.$m[1]), 0, 24).'`', $sql);
                $sql = preg_replace('/ AUTO_INCREMENT=\d+/', '', $sql);
                DB::statement($sql);
            }
            foreach (explode(' ', self::REFERENCE) as $table) {
                DB::statement("INSERT INTO `$prefix$table` SELECT * FROM `$table`");
            }
        } finally {
            DB::statement('SET SESSION FOREIGN_KEY_CHECKS=1');
        }
        throw_if(DB::table('information_schema.key_column_usage')->where('table_schema', DB::getDatabaseName())->where('table_name', 'like', $prefix.'%')->whereNotNull('referenced_table_name')->where('referenced_table_name', 'not like', $prefix.'%')->exists(), \RuntimeException::class, 'Relasi lintas ruang demo.');
    }

    private function seed(array $passwords, string $media): void
    {
        $class = DB::table('classes')->whereNull('deleted_at')->first();
        $people = [];
        $base = random_int(100000000, 999999990);
        foreach (['Nara Pameran', 'Operator Pameran', 'Dara Simulasi', 'Raka Simulasi', 'Ayu Simulasi'] as $i => $name) {
            $user = User::forceCreate(['id' => $base + $i, 'name' => $name, 'login_id' => [Demo::STUDENT, Demo::ADMIN][$i] ?? "EXPO-P$i", 'password' => $passwords[$i] ?? Str::random(48), 'role' => $i === 1 ? 'admin' : 'student', 'is_active' => true]);
            if ($i !== 1) {
                DB::table('student_profiles')->insert(['user_id' => $user->id, 'class_id' => $class->id, 'study_program_id' => $class->study_program_id]);
            }
            $people[] = $user;
        }
        [$student,$admin] = $people;
        $now = now('UTC');
        $times = ['created_at' => $now, 'updated_at' => $now];
        // Finder requires schedule coverage. Use synthetic blocks, never live lecturer identities.
        $period = DB::table('academic_periods')->where('is_active', true)->value('id');
        $subject = DB::table('subjects')->whereNull('deleted_at')->value('id');
        DB::table('academic_periods')->where('id', $period)->update([
            'start_date' => $now->copy()->subWeek()->toDateString(),
            'end_date' => $now->copy()->addMonths(2)->toDateString(),
        ]);
        foreach (\App\Services\ClassroomFinder::eligible()->orderBy('id')->get() as $i => $room) {
            DB::table('class_schedules')->insert($times + [
                'academic_period_id' => $period,
                'subject_id' => $subject,
                'room_id' => $room->id,
                'day_of_week' => 1 + ($i % 5),
                'start_time' => '08:00:00',
                'end_time' => '09:00:00',
                'is_active' => true,
            ]);
        }
        $rooms = DB::table('room_policies')->where('reservable', true)->orderBy('room_id')->limit(3)->pluck('room_id');
        foreach (['pending', 'confirmed', 'rejected'] as $i => $status) {
            $start = now('Asia/Jakarta')->addWeekdays($i + 1)->setTime(10, 0)->utc();
            $id = DB::table('reservations')->insertGetId($times + ['user_id' => $student->id, 'room_id' => $rooms[$i], 'purpose' => 'study_group', 'participant_count' => 5, 'starts_at' => $start, 'ends_at' => $start->copy()->addHour(), 'status' => $status]);
            foreach ($i === 0 ? ['pending'] : ['pending', 'reviewing', $status] as $step) {
                $decision = DB::table('reservation_decisions')->insertGetId(['reservation_id' => $id, 'actor_id' => $step === 'pending' ? $student->id : $admin->id, 'status' => $step, 'reason' => $step === 'rejected' ? 'Ruangan digunakan untuk praktikum simulasi.' : null, 'coverage_acknowledged' => $step === 'confirmed', 'created_at' => $now]);
                InAppNotifications::record($student->id, 'reservation', (string) $id, $decision, $step);
            }
        }
        foreach (['Lampu proyektor redup', 'AC ruang diskusi tidak dingin'] as $i => $title) {
            $uuid = (string) Str::uuid();
            $id = DB::table('facility_reports')->insertGetId($times + ['public_id' => $uuid, 'reporter_user_id' => $student->id, 'report_category_id' => DB::table('report_categories')->where('is_active', true)->value('id'), 'title' => $title, 'location_detail' => 'Dekanat FT · Lantai '.($i + 1), 'description' => '[Demo] '.$title.' saat kegiatan belajar kelompok. Mohon pemeriksaan teknisi.', 'status' => $i ? 'in_repair' : 'pending_verification', 'verified_by_user_id' => $i ? $admin->id : null]);
            $from = null;
            foreach ($i ? ['pending_verification', 'verified', 'in_repair'] : ['pending_verification'] as $step) {
                $transition = DB::table('report_status_histories')->insertGetId(['facility_report_id' => $id, 'actor_user_id' => $from ? $admin->id : $student->id, 'from_status' => $from, 'to_status' => $step, 'changed_at' => $now]);
                InAppNotifications::record($student->id, 'report', $uuid, $transition, $step);
                $from = $step;
            }
        }
        $workflow = app(LostFoundWorkflow::class);
        foreach ([['bag', 'Tas ransel biru', 'bags', 'lost'], ['headphones', 'Headphone hitam', 'electronics', 'found']] as $i => [$file,$title,$category,$type]) {
            $item = app(LostFoundMedia::class)->submit($workflow, $i ? $people[2] : $student, compact('category', 'type', 'title') + ['description' => '[Demo] '.$title.' di dekat meja diskusi.', 'incident_date' => $now->toDateString(), 'location_description' => 'Lobi Dekanat FT', 'photos' => [new UploadedFile("$media/$file.jpg", "$file.jpg", 'image/jpeg', null, true)]]);
            $keys = array_column($item->refresh()->gallery(false), 'id');
            $workflow->moderateItem($item, $admin, 'published', null, $keys, $keys[0], $item->photoRevision());
        }
        foreach (['Lokakarya Desain Antarmuka', 'Kelas Fotografi Kampus', 'Diskusi Teknologi Kampus'] as $i => $title) {
            $uuid = (string) Str::uuid();
            $owner = $i ? $people[2] : $student;
            $start = now('Asia/Jakarta')->addDays(4 + $i)->setTime(10, 0)->utc();
            $path = "event-submissions/$uuid.webp";
            Storage::disk('local')->put($path, file_get_contents("$media/poster.webp"));
            $submission = EventSubmission::create(['student_id' => $owner->id, 'public_id' => $uuid, 'request_id' => Str::uuid(), 'payload_hash' => hash('sha256', $uuid), 'title' => '[Demo] '.$title, 'category' => 'Simulasi pameran', 'organizer' => 'Komunitas Kreatif FT (Simulasi)', 'contact_name' => $owner->name, 'contact_value' => 'pameran@example.invalid', 'location' => 'Ruang Seminar FT', 'description' => 'Kegiatan simulasi untuk pengunjung booth UniPath. Data pendaftaran hanya digunakan dalam sesi demo.', 'starts_at' => $start, 'ends_at' => $start->copy()->addHours(2), 'poster_path' => $path, 'mode' => 'internal', 'quota' => 25, 'opens_at' => $now->copy()->subDay(), 'closes_at' => $start->copy()->subHour(), 'allow_cancel' => true, 'status' => 'pending']);
            app(EventModeration::class)->decide($admin, $uuid, true, null);
            $visitors = $i === 0 ? array_slice($people,2) : ($i === 1 ? [$student] : []);
            foreach ($visitors as $visitor) {
                app(EventParticipation::class)->change($visitor,$submission->refresh()->event->public_id,(string) Str::uuid());
            }
        }
    }
}
