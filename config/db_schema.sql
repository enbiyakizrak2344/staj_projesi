-- DEMİRBAŞ KONTROL SİSTEMİ - VERİTABANI ŞEMASI

-- Roller
CREATE TABLE roles (
    id SERIAL PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE
);

-- Fakülte/Daire/Birimler
CREATE TABLE units (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    type VARCHAR(20) CHECK (type IN ('Fakülte', 'Daire', 'Enstitü', 'Yüksekokul', 'Diğer')) NOT NULL
);

-- Kullanıcılar (Admin, User)
CREATE TABLE users (
    id SERIAL PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    role_id INT NOT NULL,
    unit_id INT NOT NULL,
    status BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES roles(id),
    FOREIGN KEY (unit_id) REFERENCES units(id)
);

-- Marka
CREATE TABLE brands (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE
);

-- Model
CREATE TABLE models (
    id SERIAL PRIMARY KEY,
    brand_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    FOREIGN KEY (brand_id) REFERENCES brands(id)
);

-- Demirbaş Türleri
CREATE TABLE asset_types (
    id SERIAL PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE
);

-- Demirbaşlar
CREATE TABLE assets (
    id SERIAL PRIMARY KEY,
    type_id INT NOT NULL,
    brand_id INT NOT NULL,
    model_id INT,
    unit_id INT NOT NULL,
    size VARCHAR(50),
    description TEXT,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (type_id) REFERENCES asset_types(id),
    FOREIGN KEY (brand_id) REFERENCES brands(id),
    FOREIGN KEY (model_id) REFERENCES models(id),
    FOREIGN KEY (unit_id) REFERENCES units(id),
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- Demirbaş Resimleri
CREATE TABLE asset_images (
    id SERIAL PRIMARY KEY,
    asset_id INT NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (asset_id) REFERENCES assets(id)
);

-- Loglar (İşlem geçmişi)
CREATE TABLE logs (
    id SERIAL PRIMARY KEY,
    user_id INT NOT NULL,
    action VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Örnek roller
INSERT INTO roles (name) VALUES ('admin'), ('user');

-- Örnek türler
INSERT INTO asset_types (name) VALUES ('Masa'), ('Sandalye'), ('Bilgisayar'), ('Yazıcı'), ('Dolap'), ('Diğer');

-- (Fakülte ve daireler için eklemeler uygulama ile yapılacak)
