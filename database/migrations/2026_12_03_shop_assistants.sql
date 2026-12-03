CREATE TABLE shop_assistants (
    id BIGINT NOT NULL AUTO_INCREMENT,
    designer_id BIGINT NOT NULL,
    assistant_user_id BIGINT NOT NULL,
    slot TINYINT UNSIGNED NOT NULL,
    status ENUM('pending','active') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    accepted_at DATETIME NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY sa_shop_slot (designer_id,slot),
    UNIQUE KEY sa_shop_user (designer_id,assistant_user_id),
    KEY sa_user_status (assistant_user_id,status),
    CONSTRAINT sa_slot_check CHECK (slot BETWEEN 1 AND 3),
    CONSTRAINT sa_designer_fk FOREIGN KEY (designer_id)
        REFERENCES designers(id) ON DELETE CASCADE,
    CONSTRAINT sa_user_fk FOREIGN KEY (assistant_user_id)
        REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE shop_assistant_permissions (
    assistant_id BIGINT NOT NULL,
    permission_key VARCHAR(80) NOT NULL,
    PRIMARY KEY (assistant_id,permission_key),
    CONSTRAINT sap_assistant_fk FOREIGN KEY (assistant_id)
        REFERENCES shop_assistants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE shop_assistant_invitations (
    id BIGINT NOT NULL AUTO_INCREMENT,
    assistant_id BIGINT NOT NULL,
    token_hash CHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    accepted_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY sai_token (token_hash),
    UNIQUE KEY sai_assistant (assistant_id),
    CONSTRAINT sai_assistant_fk FOREIGN KEY (assistant_id)
        REFERENCES shop_assistants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE shop_assistant_activity_logs (
    id BIGINT NOT NULL AUTO_INCREMENT,
    designer_id BIGINT NOT NULL,
    actor_user_id BIGINT NOT NULL,
    action VARCHAR(80) NOT NULL,
    entity_type VARCHAR(80) NULL,
    entity_id BIGINT NULL,
    metadata LONGTEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY saal_shop_date (designer_id,created_at),
    KEY saal_actor (actor_user_id),
    CONSTRAINT saal_metadata_check
        CHECK (metadata IS NULL OR JSON_VALID(metadata))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
