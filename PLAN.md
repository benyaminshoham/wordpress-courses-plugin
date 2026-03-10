# Courses Plugin — Plan

## Overview

A WordPress plugin for presenting digital courses with YouTube-embedded lessons and per-user access control. No payment processing — access is granted manually by admins or via WordPress action hooks from external systems.

---

## Feature Summary

| Feature | Implementation |
|---|---|
| Course pages | Custom Post Type (`course`), public, has archive |
| Course details | Title, editor (description), thumbnail, instructor name (meta) |
| Lessons | Repeater stored as JSON in `_course_lessons` post meta |
| Lesson fields | Title, description, YouTube URL (drag-to-reorder in admin) |
| Access control | Per-user allow-list stored in `_course_allowed_users` post meta |
| Grant access | Admin meta box UI + `do_action('courses_grant_access', $user_id, $course_id)` |
| Revoke access | Admin meta box UI + `do_action('courses_revoke_access', $user_id, $course_id)` |
| Unauthorized view | Custom no-access template (teaser: title + blurred thumbnail + message) |

---

## File Structure

```
courses/
├── courses.php                    # Main plugin file — header, constants, bootstrap
├── uninstall.php                  # Removes all plugin data on deletion
├── PLAN.md                        # This file
├── inc/
│   ├── class-course-cpt.php       # Registers 'course' CPT
│   ├── class-course-meta.php      # Instructor field + lessons repeater meta boxes
│   ├── class-course-access.php    # Access storage, has_access(), action hooks
│   ├── class-course-admin.php     # Allowed-users meta box + AJAX user search
│   └── class-course-frontend.php  # Template override + YouTube embed helper
├── assets/
│   ├── css/
│   │   ├── admin.css              # Admin meta box styles
│   │   └── frontend.css           # Course page + no-access page styles
│   └── js/
│       ├── admin-lessons.js       # jQuery UI Sortable for lesson reordering
│       └── admin-users.js         # AJAX user search and add/remove
└── templates/
    ├── single-course.php          # Full course page (authorized users)
    └── no-access.php              # Shown to unauthorized users
```

---

## Data Schema

| Post Meta Key           | Type             | Description                                  |
|-------------------------|------------------|----------------------------------------------|
| `_course_instructor`    | string           | Instructor display name                      |
| `_course_lessons`       | JSON string      | `[{title, description, youtube_url}, ...]`   |
| `_course_allowed_users` | serialized array | Array of allowed WordPress user IDs (int[])  |

---

## External API — Action Hooks

```php
// Grant a user access to a course (call from any plugin or functions.php)
do_action( 'courses_grant_access', $user_id, $course_id );

// Revoke a user's access
do_action( 'courses_revoke_access', $user_id, $course_id );
```

---

## Access Logic

1. `template_redirect` hook fires on every page load.
2. If the request is for a single `course` post:
   - Users with `edit_post` capability (admins, editors, post author) → always allowed.
   - All others → check `_course_allowed_users` meta for their user ID.
3. If access denied → render `templates/no-access.php` and exit (no redirect).

---

## Verification Checklist

- [ ] Activate plugin → `course` CPT appears in WP admin sidebar
- [ ] Create a course → add instructor, thumbnail, 2–3 lessons with YouTube URLs, reorder via drag
- [ ] Publish course → visit URL as logged-out user → no-access template shown
- [ ] Add user via admin meta box → log in as that user → full course with videos visible
- [ ] Run `do_action('courses_grant_access', $user_id, $course_id)` from `functions.php` → access granted
- [ ] Run `do_action('courses_revoke_access', $user_id, $course_id)` → access revoked
