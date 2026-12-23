CREATE TABLE IF NOT EXISTS vet_cases (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pond_id INT NOT NULL,
    species_id INT NOT NULL,
    health_record_id INT NULL,
    symptoms VARCHAR(300) NOT NULL,
    affected_pct INT NOT NULL,
    severity VARCHAR(10) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'New',
    description TEXT NOT NULL,
    reported_date DATE NOT NULL,
    assigned_vet_id INT NULL,
    diagnosis VARCHAR(200) NULL,
    certainty VARCHAR(20) NULL,
    cause_category VARCHAR(30) NULL,
    spread_risk VARCHAR(10) NULL,
    recommendation TEXT NULL,
    lab_test VARCHAR(3) NULL,
    outcome VARCHAR(20) NULL,
    followup_date DATE NULL,
    created_by INT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS case_events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    case_id INT NOT NULL,
    event_type VARCHAR(30) NOT NULL,
    details TEXT NOT NULL,
    user_id INT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS prescriptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    case_id INT NOT NULL,
    pond_id INT NOT NULL,
    item_id INT NOT NULL,
    dose_qty DECIMAL(10,2) NOT NULL,
    per_day INT NOT NULL,
    days INT NOT NULL,
    start_date DATE NOT NULL,
    withdrawal_days INT NOT NULL,
    withdrawal_end DATE NOT NULL,
    instructions VARCHAR(500) NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'Draft',
    emergency TINYINT NOT NULL DEFAULT 0,
    created_by INT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS prescription_doses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    prescription_id INT NOT NULL,
    dose_date DATE NOT NULL,
    time_slot VARCHAR(10) NOT NULL,
    planned_qty DECIMAL(10,2) NOT NULL,
    given_qty DECIMAL(10,2) NULL,
    status VARCHAR(10) NOT NULL DEFAULT 'Pending',
    given_by INT NULL,
    given_at DATETIME NULL,
    note VARCHAR(300) NULL
);

CREATE TABLE IF NOT EXISTS purchase_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    prescription_id INT NOT NULL,
    item_id INT NOT NULL,
    quantity DECIMAL(10,2) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'Draft',
    created_by INT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS vet_visits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    visit_date DATE NOT NULL,
    visit_time VARCHAR(5) NOT NULL,
    vet_id INT NOT NULL,
    purpose VARCHAR(200) NOT NULL,
    status VARCHAR(10) NOT NULL DEFAULT 'Planned',
    notes VARCHAR(500) NULL,
    created_by INT NOT NULL
);

CREATE TABLE IF NOT EXISTS vet_visit_ponds (
    visit_id INT NOT NULL,
    pond_id INT NOT NULL,
    PRIMARY KEY (visit_id, pond_id)
);

CREATE TABLE IF NOT EXISTS diseases (
    id INT AUTO_INCREMENT PRIMARY KEY,
    disease_name VARCHAR(100) NOT NULL UNIQUE,
    typical_signs VARCHAR(300) NOT NULL,
    first_checks VARCHAR(300) NOT NULL
);

CREATE TABLE IF NOT EXISTS mortality_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pond_id INT NOT NULL,
    species_id INT NOT NULL,
    record_date DATE NOT NULL,
    dead_count INT NOT NULL,
    cause VARCHAR(30) NOT NULL,
    notes VARCHAR(300) NULL,
    created_by INT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS growth_samples (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pond_id INT NOT NULL,
    species_id INT NOT NULL,
    sample_date DATE NOT NULL,
    sample_size INT NOT NULL,
    total_kg DECIMAL(10,2) NOT NULL,
    avg_g DECIMAL(10,1) NOT NULL,
    created_by INT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

INSERT IGNORE INTO diseases (disease_name, typical_signs, first_checks) VALUES
('Epizootic Ulcerative Syndrome (red spot)', 'Red spots, deep ulcers', 'Check water quality, inspect skin'),
('Fin and tail rot', 'Frayed or eroded fins', 'Check stocking density and water quality'),
('Gill rot', 'Discoloured or damaged gills', 'Inspect gills, check dissolved oxygen'),
('White spot (Ich)', 'Small white spots, rubbing', 'Inspect skin, check temperature changes'),
('Fish lice (Argulus)', 'Visible parasites, irritation', 'Inspect fins and body surface'),
('Bacterial haemorrhagic septicaemia', 'Bleeding patches, swollen belly', 'Take samples, consider lab test'),
('Low-oxygen stress', 'Surface gasping at dawn', 'Measure oxygen early morning'),
('Ammonia stress', 'Lethargy, reduced feeding', 'Check ammonia, pH and feeding rate');
