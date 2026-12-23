# Put the shop online with real orders

GitHub Pages cannot run PHP, so the full shop needs a web host with PHP 8.1 or newer and a MySQL or MariaDB database.

These steps use [alwaysdata](https://www.alwaysdata.com/en/). When this was written in December 2026, its free plan had 1 GB of space, needed no bank card, and was for personal, non-profit use. Check its current rules before you sign up. Menu names may change a little.

## 1. Create your account

Sign up for the free plan. Your account name becomes your address: `https://YOURNAME.alwaysdata.net`.

## 2. Create the database

1. In the alwaysdata control panel, open **Databases > MySQL** (it may say MariaDB).
2. Create a database user with its own password.
3. Create a database, and give that user all rights on it.
4. Write down the database host, name, user and password.

## 3. Make the upload folder

Double-click `prepare-upload.bat`. It asks for the database details and a new staff password, then makes a folder called `upload`. Passwords do not show while you type them.

## 4. Upload

1. In the control panel, open **Remote access > SSH/SFTP** and allow login with a password.
2. Open [FileZilla](https://filezilla-project.org/) or another SFTP program and connect:
   - Host: `sftp://ssh-YOURNAME.alwaysdata.net`
   - User: `YOURNAME`
   - Port: `22`
3. In the control panel, open **Web > Sites** to see which folder your site uses. It is usually `www`.
4. Upload everything **inside** `upload` into that folder. Replace the host's own `index.html` if there is one.
5. In **Web > Sites**, set the site type to PHP, choose PHP 8.1 or newer, and turn on the redirect from HTTP to HTTPS.

## 5. Check it

1. Open `https://YOURNAME.alwaysdata.net` and place a test order. The receipt should say "Saved in the shop's database."
2. Open `https://YOURNAME.alwaysdata.net/backend/staff.php` and log in with your staff password. The order should be there.
3. Open `https://YOURNAME.alwaysdata.net/backend/config.php`. It must say **Forbidden**. If it does not, take the site down and ask the host how to turn on `.htaccess` files.

Then share the first address with your friends. Keep the staff password to yourself.

## If something goes wrong

| What you see | What to do |
| --- | --- |
| The receipt says "Saved on this device only" | The backend did not answer. Log in to the staff page to see the reason. |
| "The database is not answering" | Check the database details, run `prepare-upload.bat` again, and upload `backend/config.php` again. |
| "No staff password has been set" | `backend/config.php` was not uploaded. |
| "Too many tries" | Wait 15 minutes. |

## Looking after it

- Orders hold people's names. Delete old ones on the staff page when you no longer need them.
- A free account may be suspended if you do not log in to the control panel for a few months.
- To update the shop later, run `prepare-upload.bat` again and upload the new files. Your orders stay in the database.
