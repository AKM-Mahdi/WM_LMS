=== Wemisc LMS ===
Contributors: wemisc
Tags: lms, courses, e-learning, quiz, woocommerce
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A fast, complete LMS: drag-and-drop course builder, distraction-free course player, student dashboard and WooCommerce selling.

== Description ==

Wemisc LMS lets you build a course, sell it through WooCommerce or give it away, and take students through it.

**Built to be fast.** Progress, enrolments and notes live in indexed database tables, not post meta. Course outlines are cached. The course player is rendered on the server and uses the WordPress Interactivity API that ships with WordPress, so no extra JavaScript framework loads on the front end. Scripts and styles load only on LMS pages.

= Features =

* Unlimited courses, sections and lessons
* Drag-and-drop course builder with autosave
* Video lessons (YouTube, Vimeo, self-hosted MP4) and text lessons
* Free preview lessons
* Categories and levels
* Course player: progress bar, resume where you left off, lesson search, collapsible sections, light and dark mode, notes, resources, picture-in-picture and playback speed for self-hosted video
* Students: list, search, filter, manual enrol and unenrol, progress per student
* Student dashboard: my courses, progress, notes, orders
* Free courses, or paid courses with sale prices through WooCommerce
* Emails: enrolment and course completed (each can be turned off)
* Blocks: Course grid and Student dashboard. Shortcodes: `[wemisc_courses]`, `[wemisc_dashboard]`
* Developer-friendly: actions, filters, REST API and React slots for add-ons

= Wemisc LMS Pro =

Pro is a separate add-on with quizzes, certificates, reports, drip content, assignments, native payments, multiple instructors and more. Everything in this plugin works fully without it.

== Installation ==

1. Install and activate the plugin.
2. Go to **Wemisc LMS → Courses → Add new course**.
3. Add sections and lessons in the Curriculum tab, then publish.
4. To sell courses, install WooCommerce and choose **One-time** in the Pricing card.

A **Student Dashboard** page is created on activation. You can change it in **Wemisc LMS → Settings → Pages**.

== Frequently Asked Questions ==

= Do I need WooCommerce? =

Only for paid courses. Free courses work without it.

= Does it work with my theme? =

Yes. Course pages add their content through the normal post content, so they work in block themes and classic themes. Lessons open in a full-screen course player.

= Can students see paid lessons without buying? =

No. Lesson content is only sent to enrolled students. Lessons marked as free preview are open to everyone.

= Does the plugin slow down my site? =

No. Nothing loads on pages that are not part of the LMS.

== External services ==

This plugin embeds videos from third-party services **only when you add a YouTube or Vimeo link to a lesson or course**. The visitor's browser then loads the video from that service.

* **YouTube** (Google), embedded from the privacy-enhanced domain youtube-nocookie.com. The video ID and the visitor's browser data are sent to YouTube when the video loads. [Terms of Service](https://www.youtube.com/t/terms), [Privacy Policy](https://policies.google.com/privacy).
* **Vimeo**, embedded with "do not track" turned on. The video ID and the visitor's browser data are sent to Vimeo when the video loads. [Terms of Service](https://vimeo.com/terms), [Privacy Policy](https://vimeo.com/privacy).

The plugin itself makes no other external requests and does not track anything.

== Privacy ==

The plugin stores, for each logged-in student: course enrolments, lesson progress and video position, and notes they write. This data is stored in your own WordPress database and is never sent anywhere. If "Delete all data on uninstall" is turned on in Settings → Advanced, it is removed when the plugin is deleted.

== Source code ==

The admin screens are built with @wordpress/scripts. The unminified source is in the `src/` folder of this plugin. To build: `npm install && npm run build`. The course player (`assets/js/player.js`) and block editor script (`assets/js/blocks.js`) are not built and ship as readable source.

Wemisc LMS uses the Bricolage Grotesque font (Copyright 2022 The Bricolage Grotesque Project Authors, SIL Open Font License 1.1, see `assets/fonts/OFL.txt`). It is bundled with the plugin and loaded from your own site, never from Google.

== Screenshots ==

1. Course builder with drag-and-drop curriculum.
2. Course player in light and dark mode.
3. Students.
4. Student dashboard.

== Changelog ==

= 1.0.0 =
* First release.
