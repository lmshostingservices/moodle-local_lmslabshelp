# LMS Labs Help Assistant (local_lmslabshelp)

## Summary

AI-powered Moodle help for teachers, managers and administrators, right inside Moodle.

## Description

LMS Labs Help Assistant adds a help page (/local/lmslabshelp/index.php) where teachers, managers and administrators can ask questions about Moodle and get step-by-step answers tailored to their role, with links to the right pages on the site. It lists the LMS Labs plugins installed on the site with links to their documentation. It connects to LMS Labs AI with a Site ID and API key, and each answer uses one of the site's credits.

## Who can use it

- *local/lmslabshelp:view* lets a person ask questions. By default it is given to managers, course creators and teachers (a teacher of any course can use the page). Students and the Authenticated user role do not have it; an administrator can give it to them in *Site administration > Users > Permissions > Define roles*.
- *local/lmslabshelp:manage* (managers) shows the site's credit balance.
- *Questions per person per day* in the plugin settings limits how many questions each person can ask in 24 hours (default 20, 0 for no limit).

## Moving from AI Moodle Support

Before version 2.0.0 this plugin was called AI Moodle Support (local_moodlesupport). It is now LMS Labs Help Assistant (local_lmslabshelp), because the Moodle Marketplace does not allow the Moodle trademark in a plugin's name. Install it on a site that has local_moodlesupport and it copies the settings, the generated help content, the credit log and permission overrides. Then uninstall AI Moodle Support from *Site administration > Plugins > Plugins overview*.

## Requirements

Moodle 4.4 to 5.3 (version.php declares the same range).

## Licence

GNU GPL v3 or later.
