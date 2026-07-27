-- Project Professor application state.
--
-- SQLite holds application state only: the library index, analysis job state,
-- the cross-project learner model, and per-lesson progress. The durable
-- repository understanding and curriculum live as Markdown/JSON artifacts under
-- projects/<slug>/ and are the source of truth. These tables are an index and
-- a cache over those artifacts, plus mutable learner state.

CREATE TABLE IF NOT EXISTS projects (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    owner TEXT NOT NULL,
    repository TEXT NOT NULL,
    slug TEXT NOT NULL UNIQUE,
    github_url TEXT NOT NULL UNIQUE,
    description TEXT,
    default_branch TEXT NOT NULL,
    analyzed_commit TEXT,
    primary_language TEXT,
    languages_json TEXT NOT NULL DEFAULT '[]',
    frameworks_json TEXT NOT NULL DEFAULT '[]',
    license_name TEXT,
    repository_size_kb INTEGER NOT NULL DEFAULT 0,
    stars INTEGER NOT NULL DEFAULT 0,
    status TEXT NOT NULL DEFAULT 'needs_analysis',
    analysis_scope TEXT,
    artifact_path TEXT NOT NULL,
    created_at TEXT NOT NULL,
    updated_at TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS project_events (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    project_id INTEGER NOT NULL,
    event_type TEXT NOT NULL,
    message TEXT NOT NULL,
    created_at TEXT NOT NULL,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
);

-- Resumable analysis state machine. One row per project; the coding agent (not
-- the hosted app) advances the stages and records where it left off.
CREATE TABLE IF NOT EXISTS analysis_jobs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    project_id INTEGER NOT NULL UNIQUE,
    status TEXT NOT NULL DEFAULT 'queued',
    current_stage TEXT,
    last_successful_stage TEXT,
    target_commit TEXT,
    error TEXT,
    created_at TEXT NOT NULL,
    updated_at TEXT NOT NULL,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
);

-- Cross-project learner model. A concept understood in one repository is
-- remembered here so a future curriculum can build on prior exposure.
CREATE TABLE IF NOT EXISTS learner_concepts (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    concept TEXT NOT NULL UNIQUE,
    name TEXT NOT NULL,
    confidence INTEGER NOT NULL DEFAULT 0,
    encounters_json TEXT NOT NULL DEFAULT '[]',
    last_encountered TEXT
);

-- Per-lesson completion and self-assessment for a project.
CREATE TABLE IF NOT EXISTS lesson_progress (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    project_id INTEGER NOT NULL,
    module_id TEXT NOT NULL,
    lesson_id TEXT NOT NULL,
    self_rating INTEGER,
    completed_at TEXT NOT NULL,
    UNIQUE (project_id, lesson_id),
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_projects_updated_at ON projects(updated_at DESC);
CREATE INDEX IF NOT EXISTS idx_project_events_project ON project_events(project_id, created_at DESC);
CREATE INDEX IF NOT EXISTS idx_lesson_progress_project ON lesson_progress(project_id);
