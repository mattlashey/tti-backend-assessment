# TTI Backend Engineer Assessment

### Setup
-NOTE: I had issues getting MySQL working locally, and I had continued with sqlite. You can make changes to the `.env` file to set MySQL as the default.
-Run migrations
-Run seeder `php artisan db:seed --class=DatabaseSeeder`
-Run `php artisan test` for tests
-Use Postman to send requests (I have not used Sanctum before. If requests return unauthorized, remove the `middleware('auth:sanctum')` call in the `api.php`, for testing purposes of course).

### Design Decisions/Trade-offs
-I did not make any front-end changes, but would prefer to have something visually to see.
-For future integrity, I would prefer not to have a `patients` table. Ideally, we would have a `roles` table and assign users to specific roles to create a form of heirarchy and seperate users by type. This would be expanded upon so we can have separation of patients, clinician types, and staff/admin users. Additionally, a `users_info` table would be better for holding misc info on users, such as medical record numbers.