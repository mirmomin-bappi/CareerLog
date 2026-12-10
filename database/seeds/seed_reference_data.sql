-- ============================================================================
-- CareerLog: Reference Lookup Seed Data
-- File: database/seeds/seed_reference_data.sql
-- Description: Populates standardized application statuses and skill catalog.
-- ============================================================================

USE careerlog_db;

INSERT INTO statuses (status_name, stage_order, is_terminal, badge_color) VALUES
    ('Applied',              1, FALSE, 'primary'),
    ('Screening',            2, FALSE, 'info'),
    ('Technical Interview',  3, FALSE, 'warning'),
    ('HR Interview',         4, FALSE, 'warning'),
    ('Final Interview',      5, FALSE, 'purple'),
    ('Offer',                6, TRUE,  'success'),
    ('Rejected',             7, TRUE,  'danger'),
    ('Withdrawn',            8, TRUE,  'secondary')
ON DUPLICATE KEY UPDATE
    stage_order = VALUES(stage_order),
    is_terminal = VALUES(is_terminal),
    badge_color = VALUES(badge_color);

INSERT INTO skills (skill_name, category) VALUES
    ('PHP',            'Language'),
    ('SQL',            'Language'),
    ('JavaScript',     'Language'),
    ('Python',         'Language'),
    ('Java',           'Language'),
    ('TypeScript',     'Language'),
    ('MySQL',          'Database'),
    ('PostgreSQL',     'Database'),
    ('Redis',          'Database'),
    ('Laravel',        'Framework'),
    ('React',          'Framework'),
    ('Bootstrap',      'Framework'),
    ('Docker',         'Cloud/DevOps'),
    ('AWS',            'Cloud/DevOps'),
    ('Git',            'Cloud/DevOps'),
    ('Linux',          'Cloud/DevOps'),
    ('REST API',       'Other'),
    ('System Design',  'Other'),
    ('Communication',  'Soft Skill'),
    ('Japanese (JLPT)','Soft Skill')
ON DUPLICATE KEY UPDATE
    category = VALUES(category);
