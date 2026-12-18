LOKISA SOFTWARE — INFINITYFREE PACKAGE
======================================

CONTENTS
--------
index.php       The complete website and admin application in one PHP file.
database.sql    MySQL tables and starter services/projects.
README.txt      This setup guide.

INSTALL ON INFINITYFREE
-----------------------
1. Sign in to InfinityFree and open your hosting account's Control Panel.
2. Open MySQL Databases and create a database.
3. Open phpMyAdmin for that database.
4. Select the database and import database.sql.
5. Open index.php in a text editor.
6. At the top of index.php, replace:
      DB_HOST
      DB_NAME
      DB_USER
      DB_PASS
   with the exact values displayed by InfinityFree. Do not use localhost/root/blank password.
7. Upload index.php to htdocs (or the document root for your domain).
8. Visit your domain. The public website should appear.
9. Visit https://YOUR-DOMAIN/index.php?page=admin.
10. Since the admins table is initially empty, create the first administrator.
    Use a unique password of at least 12 characters.
11. Once created, public administrator registration is disabled.

CONTACT DETAILS
---------------
The website displays and links to: mosebots11@gmail.com
Phone/WhatsApp: +266 5998 1177
Location: Maseru, Lesotho

IMPORTANT
---------
- The contact form stores enquiries in the database and displays them in the admin dashboard.
- It does not automatically send an email. InfinityFree free hosting has restrictions on PHP mail().
  You can add an external SMTP/email API later if you want email notifications.
- Change the database credentials before publishing.
- Keep your database password private.
- Use HTTPS and enable it in your hosting control panel when available.
- Keep backups of your database.
- The site loads Google Fonts and Font Awesome from third-party CDNs; an internet connection is needed for those icons/fonts.
- The homepage avoids unverifiable claims such as client counts, awards or partner certifications.
- This package is designed for InfinityFree's PHP/MySQL hosting. It has not been deployed to your specific hosting account.
