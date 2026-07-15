# LAMP Issue Tracker

A lightweight Jira-like issue tracker built for a LAMP stack using PHP, MySQL, Apache, and plain CSS.

## Features

- User registration with username and email
- Login/logout with PHP sessions
- Password reset by email address through token links
- GitHub account linking on user profiles
- Application CRUD with unique application IDs
- Ticket CRUD scoped to applications
- Ticket edit/delete permissions limited to ticket creators
- Auto-generated ticket numbers by type: `I1`, `B1`, `F1`
- Ticket comments
- GitHub branch creation button using ticket number and title, such as `F1-Add-login-button`
- Recent branch commit display through GitHub API, filtered to commits after branch creation
- Ticket closing with saved commit history snapshot

## Requirements

- Apache with PHP 8.1+
- MySQL 8+
- PHP extensions: `pdo_mysql`, `curl`, `openssl`
- Optional: GitHub personal access token with `repo` permissions for private repositories or branch creation

## Setup

1. Create a MySQL database.
2. Import the schema:

   ```sql
   SOURCE database/schema.sql;
   ```

3. Copy `config/config.local.php` to `config/config.php` and update database, mail, app URL/path, and GitHub settings.
4. Point Apache document root to `public/`.
5. Ensure URL rewriting is not required; this app uses simple PHP page routing.

For your current development URL, keep these values:

```php
'base_url' => 'http://localhost/projectsTracker/public',
'base_path' => '/projectsTracker/public',
```

## Default Local Apache VirtualHost Example

```apache
<VirtualHost *:80>
    ServerName projects-tracker.local
    DocumentRoot "c:/Users/dzm20/Repos/projectsTracker/public"
    <Directory "c:/Users/dzm20/Repos/projectsTracker/public">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

## GitHub Integration Notes

- Store repository names as `owner/repo` on applications.
- Branch creation uses the repository default branch SHA from GitHub.
- Branch names are generated as `{ticket_number}-{slugified-title}`.
- Recent commits are fetched for the branch attached to each ticket using the branch creation timestamp.
- When a ticket is closed, current branch commits are copied into `ticket_commit_snapshots` and displayed from the local database afterward.

