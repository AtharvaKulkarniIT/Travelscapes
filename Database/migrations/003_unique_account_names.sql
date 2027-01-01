ALTER TABLE admin_login
    ADD UNIQUE KEY admin_login_name_unique (Admin_Name);

ALTER TABLE login
    ADD UNIQUE KEY login_email_unique (usersEmail),
    ADD UNIQUE KEY login_username_unique (usersuid);
