# Host St. Kalooli Lwanga SS on cPanel

All website content, photos, student records, marks, attendance and fees stay in **your cPanel account**. Nothing is stored on Vercel or another cloud database.

## 1. Build the site on your computer

```bash
pnpm install
pnpm build
node scripts/prepare-cpanel.mjs
```

This creates an `out/` folder with the public website plus the PHP admin system.

## 2. Create a MySQL database in cPanel

1. Open **MySQL Databases**.
2. Create a database, for example `school`.
3. Create a database user and give it **All Privileges** on that database.
4. Note the full names cPanel shows, such as `username_school`.

## 3. Upload the files

1. Open **File Manager** → `public_html`.
2. Upload everything inside `out/` (not the `out` folder itself).
3. Make sure these exist:
   - `index.html`
   - `install.php`
   - `admin/`
   - `api/`
   - `images/`
   - `.htaccess`

## 4. Install the school system

1. Visit `https://your-domain/install.php`
2. Enter:
   - Host: `localhost`
   - Database name, user and password from cPanel
   - A first admin password of at least 8 characters
3. After success, open `https://your-domain/admin/` or click **Staff login** on the website.
4. Sign in with username `admin` and the password you set.
5. Change the password immediately.

## 5. What staff can do

- **Website settings, pages, gallery, news, leadership** — update the public site
- **Student profiles and guardians**
- **Enrolment** by year, class and stream
- **Daily attendance**
- **Marks entry and automatic grading**
- **Printable mark sheets**
- **Report cards** with comments
- **Fee structures, invoices, payments and printable receipts**

Create extra staff accounts under **Staff accounts** and give each person a role: headteacher, director of studies, teacher, class teacher or bursar.

## Photo speed

Gallery grids use small thumbnails. Full photos load only when opened. New uploads in the admin panel are compressed on the server with PHP GD.

## If the installer cannot write `config.php`

In File Manager, set the site folder permissions so PHP can create `config.php`, then run the installer again. After installation, keep `config.php` private. The included `.htaccess` already blocks public access to it.
