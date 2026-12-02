<?php

use yii\db\Migration;

class m261113_000001_support_auto_open_rules extends Migration
{
    public function safeUp(): void
    {
        $this->addColumn('support_settings', 'auto_open_on_exit', $this->boolean()->notNull()->defaultValue(true));
        $this->execute('DROP INDEX uq_support_entry_points_manager_question');
        $this->execute("UPDATE support_entry_points SET prompt_paths = (prompt_paths #>> '{}')::jsonb WHERE jsonb_typeof(prompt_paths) = 'string'");
        $this->execute(<<<'SQL'
CREATE FUNCTION sw_check_manager_question_paths() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    PERFORM pg_advisory_xact_lock(26111301, NEW.public_key::integer);
    IF EXISTS (
        SELECT 1 FROM support_entry_points
        WHERE public_key = NEW.public_key AND response_type = 'manager_question'
          AND id IS DISTINCT FROM NEW.id
          AND (prompt_paths = '[]'::jsonb OR NEW.prompt_paths = '[]'::jsonb
               OR jsonb_exists_any(prompt_paths, ARRAY(SELECT jsonb_array_elements_text(NEW.prompt_paths))))
    ) THEN
        RAISE EXCEPTION USING ERRCODE = '23505', CONSTRAINT = 'sw_manager_question_paths',
            MESSAGE = 'Overlapping manager question paths';
    END IF;
    RETURN NEW;
END;
$$
SQL);
        $this->execute(<<<'SQL'
CREATE TRIGGER sw_manager_question_paths
BEFORE INSERT OR UPDATE ON support_entry_points FOR EACH ROW
WHEN (NEW.response_type = 'manager_question')
EXECUTE FUNCTION sw_check_manager_question_paths();
SQL);
    }

    public function safeDown(): bool
    {
        return false;
    }
}
