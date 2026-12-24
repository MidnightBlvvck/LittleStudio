# Little Studio

A website where creation and ideas closeness and friendships become one.

A website for booking workshops in cafés in Sulaimani and Erbil (clay, painting, baking, latte art and more).
Final project for Web Programming. Made with PHP, MySQL, HTML and CSS on XAMPP.

## How to run

1. Put the `littlestudio` folder in `C:\xampp\htdocs\`
2. Start Apache and MySQL in XAMPP
3. Go to `http://localhost/phpmyadmin`, open Import, choose `littlestudio_db.sql` and import it
4. Go to `http://localhost/littlestudio`

If you want to import again, delete the `littlestudio_db` database first.

## Accounts

The password for every account is `studio123`.

- Admin: admin@littlestudio.test
- Organizer: organizer@littlestudio.test
- User: user@littlestudio.test
- More users: lana@, rezhna@, dilan@ and sara@littlestudio.test (they wrote the sample reviews)

## Features

Visitors can search and filter workshops by city, category and date, and see seats left, ratings and reviews.

Users can book a seat, choose their drink, pay at the café or upload an FIB / FastPay screenshot,
print their ticket, cancel up to 24 hours before, and review a workshop after they went to it.

Organizers (creators) ask to host when they register. When the admin approves them they can request tables
from a café, add workshops and time slots, see who is coming, confirm payments, mark pieces as ready,
add photos and download the attendee list as a CSV file.

The admin approves creators and café requests and manages users, venues, drinks and categories.

## Files

- `index.php` home page
- `workshops.php` all workshops with search and filters
- `workshop.php` one workshop
- `book.php` booking form
- `ticket.php` the ticket after booking
- `my-bookings.php` the user's bookings and reviews
- `gallery.php` photos from past workshops
- `register.php`, `login.php`, `logout.php`
- `organizer/` the organizer pages
- `admin/` the admin pages
- `includes/` database connection, functions, login check, header, footer, workshop card
- `uploads/` uploaded photos and receipts
- `assets/css/style.css`

## Security

- All queries use `prepare` and `bindParam`
- All output goes through `htmlspecialchars`
- Passwords are saved with `password_hash`
- Forms have a CSRF token
- Uploads must be JPG or PNG under 2 MB, and PHP files can't run in `uploads/`
- Users can only see and change their own bookings and tickets, and organizers only their own workshops

## Notes

- The cafés, workshops and the FIB / FastPay number are sample data.
- The sample photos are from Unsplash and load from the internet.

## AI help

I used an AI assistant (Claude) while making this project, and it was really helpful.
I planned the idea, the pages and the features, chose the design and the colors, and tested everything.
It helped me improve the design step by step until I reached this final version.

While working on it I learned how the parts fit together: connecting to MySQL with PDO,
prepared statements with `bindParam`, sessions and login, password hashing, CSRF tokens,
safe file uploads, owner checks, search with `LIKE`, `AVG()` and `COUNT()` with `GROUP BY`,
exporting CSV files, and styling a whole site with one CSS file.
