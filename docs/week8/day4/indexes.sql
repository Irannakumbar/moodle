-- W8D4 Performance Audit: Targeted non-destructive PostgreSQL indexes
-- Safe to run repeatedly (IF NOT EXISTS). Does not modify Moodle core tables/data.

-- Q1: Accelerate student dashboard / recommendations grade lookups
CREATE INDEX IF NOT EXISTS idx_cynaris_gg_user_visible
    ON mdl_grade_grades (userid, itemid)
    WHERE finalgrade IS NOT NULL AND hidden = 0 AND excluded = 0;

-- Q2: Accelerate 7-day login counts without filtering unrelated log actions
CREATE INDEX IF NOT EXISTS idx_cynaris_log_action_time
    ON mdl_logstore_standard_log (action, timecreated);

-- Q3: Accelerate active enrolment + course completion lookups
CREATE INDEX IF NOT EXISTS idx_cynaris_enrol_active
    ON mdl_enrol (status, courseid)
    WHERE status = 0;

CREATE INDEX IF NOT EXISTS idx_cynaris_ue_active
    ON mdl_user_enrolments (enrolid, userid)
    WHERE status = 0;

ANALYZE mdl_grade_grades;
ANALYZE mdl_logstore_standard_log;
ANALYZE mdl_enrol;
ANALYZE mdl_user_enrolments;
