<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void { $this->install(true); }
    public function down(): void { $this->install(false); }
    private function install(bool $fixed): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS trg_scan_apres_insert');
        // MySQL evaluates assignments in a single-table UPDATE left to right.
        // Set status before incrementing, using the old count + 1 exactly once.
        $status = "statut = CASE WHEN statut = 'ACTIF' AND nb_scans_max > 0 AND nb_scans_actuel + 1 >= nb_scans_max THEN 'EXPIRE' ELSE statut END";
        $count = 'nb_scans_actuel = nb_scans_actuel + 1';
        if (!$fixed) $status = "statut = CASE WHEN nb_scans_max > 0 AND nb_scans_actuel + 1 >= nb_scans_max THEN 'EXPIRE' ELSE statut END";
        $set = $fixed ? "$status, $count" : "$count, $status";
        DB::unprepared("CREATE TRIGGER trg_scan_apres_insert AFTER INSERT ON scans FOR EACH ROW BEGIN IF NEW.bloque = 0 THEN UPDATE qr_codes SET $set WHERE id = NEW.qr_id; END IF; END");
    }
};
