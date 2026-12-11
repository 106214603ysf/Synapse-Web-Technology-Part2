# Synapse Digital Health – Careers Website (Part 2)

Dynamic, database-driven recruitment website for **Synapse Digital Health** (industry G01: Digital Health & Wellness Provider).
Built for COS10026 Web Technology Project, Applied Web Project – Part 2 (Server-Side & Dynamic Web Programming), 2026.

Part 2 turns the static Part 1 website into a working web application with **PHP** and **MySQL**.

## Links
- GitHub repository (Part 2): https://github.com/106214603ysf/Synapse-Web-Technology-Part2
- Jira board: https://synapse2026.atlassian.net/jira/software/projects/SCRUM/boards/1/backlog
- Part 1 repository: https://github.com/106214603ysf/Synpase-Web-Technology-Project
- Live site (Part 1): https://106214603ysf.github.io/Synpase-Web-Technology-Project/
  GitHub Pages can only show HTML and CSS, so the live site is the Part 1 version. Part 2 needs PHP and MySQL,
  so it runs locally with XAMPP (steps below).

## How to run it (XAMPP)
1. Copy the `project2` folder into `C:\xampp\htdocs\` (Windows) or `/Applications/XAMPP/htdocs/` (Mac).
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin`, click **Import**, choose `synapse_db.sql` and click **Import**.
   This creates the `synapse_db` database with all six tables. It can be imported again at any time.
4. Open `http://localhost/project2/index.php`.

**Manager login:** username `admin`, password `admin` (`http://localhost/project2/login.php`).

**Jobs admin login:** username `jobs`, password `jobs` (same login page). Opens `manage_jobs.php` to add, edit, close and delete jobs.

## Pages and files
| File | What it does | Built by |
| --- | --- | --- |
| `index.php` | Home page: company intro, job search box, vacancies table loaded from the `jobs` table | Abrar Salahuddin |
| `jobs.php` | Every job and all its details loaded from the `jobs` and `job_list_items` tables, with a search bar | Youssof Hussein |
| `search.php` | Searches the jobs by title, reference, description, responsibility or requirement | Youssof Hussein |
| `apply.php` | Job application form (browser validation turned off, answers kept if there are errors) | Amani Aly |
| `process_eoi.php` | Cleans and validates every field on the server, creates the `eoi` table if needed, saves the application and shows the EOI number | Amani Aly |
| `about.php` | Group details, member contributions and quotes loaded from the `about` table, group photo, fun facts | Abdullah Maithalouni |
| `login.php` / `logout.php` | Secure staff login and logout; sends HR to `manage.php` and the jobs admin to `manage_jobs.php` | Abdullah Maithalouni |
| `manage_jobs.php` | Jobs admin page: add, edit, change availability (Open, Limited spaces, Closed) and delete jobs | Abdullah Maithalouni |
| `manage.php` | HR manager dashboard: list, filter and sort EOIs, change status, delete | Youssof Hussein |
| `update_eoi.php` / `delete_eoi.php` | Change an EOI's status / delete EOIs (all for a job, or one) | Abrar Salahuddin |
| `header.inc`, `nav.inc`, `footer.inc` | Shared header, menu and footer included on every page | Abdullah Maithalouni |
| `settings.php` | Database settings (no password) used for every connection | Abdullah Maithalouni |
| `styles/style.css` | Shared stylesheet; `styles/images/` holds the CSS background graphic | Whole team |
| `synapse_db.sql` | Creates the whole database with its data | Whole team |

## Database (`synapse_db`)
All tables are in **third normal form (3NF)**: every field holds a single value, every table has a single-column
primary key, and no field depends on another non-key field. Foreign keys link the tables together.

| Table | Contents |
| --- | --- |
| `jobs` | One row per job: reference, title, description, salary, reporting line, location, employment, closing date, `status` (`Open`, `Limited spaces`, `Closed`; closed jobs are hidden from the public pages) |
| `job_list_items` | Each job's responsibilities, essential and preferable requirements, one item per row (linked to `jobs`) |
| `eoi` | One field for every input on the apply form (each skill is its own yes/no column), plus `status` (`New`, `Current`, `Final`, default `New`); `job_ref` linked to `jobs` |
| `users` | Staff usernames, **hashed** passwords and `role` (`hr` or `jobs`) |
| `about` | Each member's Project 1 and Project 2 contributions, quote and translation (linked to `languages`) |
| `languages` | Each language code and its name (e.g. `ar` = Arabic), stored once |

## Application checks (`process_eoi.php`)
Every check is done on the server (browser validation is turned off). An application is only saved if:
- the job reference is 5 letters or numbers, belongs to a **real job** in the `jobs` table, that job is not Closed, and its closing date has not passed
- first name is letters only and last name is letters or spaces, each up to 20 characters
- date of birth is a real date in dd/mm/yyyy format and the applicant is 15 to 80 years old
- gender is Male or Female
- street and suburb are filled in (up to 40 characters each) and the state is one of the eight Australian states and territories
- the postcode is 4 digits and **matches the state** (for example, VIC postcodes start with 3 or 8)
- the email is in a **valid format** (checked with a regular expression), and the phone number is 8 to 12 digits
- at least one skill is ticked

`apply.php` lists the open jobs and suggests their reference numbers as the applicant types.

## Sample data
`synapse_db.sql` adds three jobs (FE001 Front-End Web Developer, UX002 UX Designer, DA003 Health Data Analyst),
all closing on 2 February 2027, and four sample applications so the manager page has data to work with.

## HR manager features (`manage.php`)
- List all EOIs, or list by job reference, by first name, last name or both, and by status
- Choose the sort field and order
- Change an EOI's status
- Delete all EOIs for a job reference (with a confirm tick box), or delete one EOI
- Summary tiles showing how many applications have each status

## Jobs admin features (`manage_jobs.php`)
- Add a job with every detail, including its responsibilities and requirements (one per line)
- Edit any job, including closed ones
- Change a job's availability: Open, Limited spaces or Closed (closed jobs are hidden on the Jobs, Home, Search and Apply pages and cannot be applied for)
- Delete a job; a job that already has applications cannot be deleted and should be set to Closed instead

## Security
- Server-side validation and sanitising of every input (`trim`, `stripslashes`, `htmlspecialchars`, regular expressions)
- All browser (HTML5) form validation turned off on the application form, as required
- Prepared statements for every query that uses user input (stops SQL injection)
- Passwords stored as hashes (`password_hash` / `password_verify`), never as plain text
- New session ID after login, login blocked for 5 minutes after 3 wrong attempts
- Manager pages, and `process_eoi.php`, `update_eoi.php` and `delete_eoi.php`, cannot be opened directly
- Each login only reaches its own pages: HR cannot open `manage_jobs.php`, and the jobs admin cannot open the applications pages
- The session is kept on every page, so a manager stays logged in while browsing until they log out

## Improvements after Part 1 feedback
- **Innovation:** a live chat assistant (Tawk.to) on every page, a link to our Instagram account (@synapsedigitalhealth) in the footer, and a Manage Jobs page (`manage_jobs.php`) where a jobs admin adds, edits, closes and deletes jobs without changing any code
- **Apply page:** email checked with a regular expression on the server, plus extra checks so only real information is saved (see below)
- **Jobs page:** a short description of each job at the top
- **CSS:** background graphic in `styles/images/`, stylesheet moved into the `styles/` folder

## Accessibility and inclusion
Semantic HTML, skip link, `aria-current` navigation, alt text on all images, labelled form fields, errors announced
with `role="alert"`, visible keyboard focus, colour contrast checked, status shown in words as well as colour,
responsive layout, and an Acknowledgement of Country with an inclusion statement for Aboriginal and Torres Strait
Islander peoples.

## Team (Synapse group)
Amani Aly (106212283), Abdullah Maithalouni (106194323), Youssof Hussein (106214603), Abrar Salahuddin (106716811)

## Credits and acknowledgements
- Hero photo: "Close up of a Doctor Writing" by Gustavo Fring on Pexels (free licence): https://www.pexels.com/photo/close-up-of-a-doctor-writing-6285374/
- Logo: created by Abrar Salahuddin using GIMP.
- Group photo: taken by the team.
- Background wave graphic (`styles/images/waves.svg`): designed by the Synapse group.
- Live chat: Tawk.to (https://www.tawk.to/).
- Fonts: Inter from Google Fonts.
- Claude was used as a helping tool; the team reviewed and tested all work.
