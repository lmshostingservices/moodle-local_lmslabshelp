## [v2.1.0] - 2026-12-18

### Security
- Only staff can use the help page by default. Asking a question spends the site's LMS Labs credits, and earlier versions let every signed-in user (students included) ask questions and see the balance. The view capability now goes to managers, course creators and teachers; upgrading removes it from the Student, Authenticated user and Guest roles. Give it back in Define roles if you want learners to use the page.
- Only managers (local/lmslabshelp:manage) see the credit balance. The unused consume_credit web service is removed.
- New setting *Questions per person per day* (default 20) limits how many questions each person can ask.
- The answer instructions are now built on the server, and questions are limited to 500 characters, so the service only answers Moodle help questions.

### Changed
- The page no longer links to pricing or offers downloads of other plugins. It lists only the LMS Labs plugins installed on the site, with links to their documentation.
- The page JavaScript is now an AMD module that calls Moodle web services (core/ajax) and renders answers with a Mustache template. The old ajax.php endpoint is removed.
- All page text uses language strings, so it can be translated. Answer language names come from Moodle's language list.
- Uses Moodle's curl class and the core_external classes, autoloads its classes, and no longer changes the session after closing it.
- get_plugin_info now checks the context and capability.
- Requires Moodle 4.4 or later (tested on 4.4, 4.5, 5.2 and 5.3).

## [v2.0.0] - 2026-12-09

### Changed
- New name: AI Moodle Support (local_moodlesupport) is now LMS Labs Help Assistant (local_lmslabshelp), so it can be listed on the Moodle Marketplace, which does not allow the Moodle trademark in a plugin's name. It installs as a new plugin in local/lmslabshelp.
- Moving from the old plugin: install this one on a site that has local_moodlesupport and it copies the settings, the generated help content, the credit log and any permission overrides. Check the help page works, then uninstall AI Moodle Support from Site administration > Plugins > Plugins overview. The Site ID, API key and credits are unchanged.
- The privacy provider now describes the credit log and what is sent to LMS Labs, and supports export and deletion.

## [v1.66.14] - 2026-12-07

### Changed
- Supports Moodle 5.3. The declared supported range now runs to Moodle 5.3 (tested on 5.3.2), so the plugins overview no longer warns that this plugin does not support the site's Moodle version. Also tidies the code so it passes Moodle's own plugin checks (code style, documentation and build files only; no change to how it works). Nothing to do after upgrading.

## [v1.63.2] - 2025-12-23

### Security
- Added Privacy API provider for GDPR compliance

# Changelog - AI Support Local Plugin

All notable changes to this plugin will be documented in this file.

## [1.63.0] - 2025-12-20

### Changed
- Migrated to centralized download architecture
- Updated versioned ZIP filename

## [1.60.0] - 2025-12-01

### Added
- Enhanced AI chat support
- Context-aware responses
- Plugin-specific help
- Credit-based usage

## [1.0.0] - 2025-06-01

### Added
- Initial release
- AI-powered support chat
- Moodle 4.0+ compatibility
