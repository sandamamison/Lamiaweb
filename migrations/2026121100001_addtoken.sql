CREATE TABLE tokens (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        token VARCHAR(64) NOT NULL UNIQUE,
                        expires_at INT NOT NULL,
                        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);