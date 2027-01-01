CREATE TABLE bookings (
    booking_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT(4) NOT NULL,
    hotel_id INT(11) NOT NULL,
    city_id INT(4) NOT NULL,
    travelers SMALLINT UNSIGNED NOT NULL,
    amount_minor BIGINT UNSIGNED NOT NULL,
    currency CHAR(3) NOT NULL DEFAULT 'inr',
    stripe_checkout_session_id VARCHAR(255) DEFAULT NULL,
    status ENUM('pending', 'paid', 'cancelled') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (booking_id),
    UNIQUE KEY bookings_stripe_session_unique (stripe_checkout_session_id),
    KEY bookings_user_id (user_id),
    CONSTRAINT bookings_user_fk FOREIGN KEY (user_id) REFERENCES login (usersid),
    CONSTRAINT bookings_hotel_fk FOREIGN KEY (hotel_id) REFERENCES hotels (hotelid),
    CONSTRAINT bookings_city_fk FOREIGN KEY (city_id) REFERENCES cities (cityid)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
