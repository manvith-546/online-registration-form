# Online Registration Form

Student registration form built with **HTML, CSS, JavaScript, jQuery and PHP**.
Fill in the form and click **Register**: the details are checked and shown as a formatted, printable card.

**Live demo:** https://manvith-546.github.io/online-registration-form/

## Files
| File | What it is |
|------|------------|
| `index.php`  | Full app in one file: PHP handler + HTML + CSS + jQuery |
| `index.html` | Same page without PHP, used by GitHub Pages (builds the result in the browser) |
| `start.bat`  | Windows: double-click to run `index.php` locally with XAMPP's PHP |
| `Dockerfile` | Hosts the PHP version on Render |

## Run locally
```
php -S localhost:8000
```
Open http://localhost:8000

## Host the PHP version on Render
New → Web Service → connect this repo → Render uses the `Dockerfile` → Free plan → Create.
