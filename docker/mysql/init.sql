-- Let the application user manage the test databases (app_test, app_test1, ...)
GRANT ALL PRIVILEGES ON `app\_test%`.* TO 'app'@'%';
FLUSH PRIVILEGES;
