<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
        CREATE OR REPLACE FUNCTION prevent_posted_journal_mutation()
        RETURNS trigger AS $$
        BEGIN
            RAISE EXCEPTION 'Posted journal records are immutable';
        END;
        $$ LANGUAGE plpgsql;
        SQL);

        DB::unprepared(<<<'SQL'
        CREATE TRIGGER journal_entries_immutable
        BEFORE UPDATE OR DELETE ON journal_entries
        FOR EACH ROW
        EXECUTE FUNCTION prevent_posted_journal_mutation();
        SQL);

        DB::unprepared(<<<'SQL'
        CREATE TRIGGER journal_entry_lines_immutable
        BEFORE UPDATE OR DELETE ON journal_entry_lines
        FOR EACH ROW
        EXECUTE FUNCTION prevent_posted_journal_mutation();
        SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS journal_entry_lines_immutable ON journal_entry_lines');
        DB::unprepared('DROP TRIGGER IF EXISTS journal_entries_immutable ON journal_entries');
        DB::unprepared('DROP FUNCTION IF EXISTS prevent_posted_journal_mutation()');
    }
};
