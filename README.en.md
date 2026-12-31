*[日本語](README.md) | English*

# NExT Author Loop Block

[![Try in WordPress Playground](https://img.shields.io/badge/Try%20in-WordPress%20Playground-3858e9?logo=wordpress)](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/AtsushiA/NExT-author-loop-block/main/blueprint.json)

A WordPress block plugin that lists the authors of your site. It works like the Query Loop: the parent block decides who is listed, and you arrange blocks such as the name and biography inside it.

Use the badge above to try it in your browser on a site with demo authors. No installation needed.

## Features

- Sort by number of posts, name or author ID, ascending or descending
- Filter by role, including custom roles
- Show users without posts, or hide individual users
- List or grid layout (1 to 6 columns, fewer on narrow screens)
- Core blocks such as Heading, Group and Columns can be used inside
- Preview with your real authors in the editor

## Blocks

| Block | Purpose | Main settings |
| --- | --- | --- |
| Author Loop | Parent block that decides who is listed | Order, roles, users without posts, users to hide |
| Author Template | Repeats the blocks inside once per author | List / grid, columns, spacing |
| Author Avatar | Profile picture | Size (24–512px), link |
| Author Name | Public display name | HTML element, link |
| Author Post Count | Number of published posts | Text before and after |
| Author Biography | Biographical info | – |
| Author Archive Link | Link to the author archive | Link text |

## Usage

1. Insert the "Author Loop" block. The avatar, name, post count, biography and link are already in place
2. Set the order and the roles to display in the sidebar
3. Add, remove or rearrange the blocks inside "Author Template". Changes to one author apply to all of them

## Who is listed

- Users with at least one published post (`post`). Password protected posts count; private posts, pages and custom post types do not
- Users with the Subscriber role are never listed, even if they have other roles or posts
- At most 50 users. Use this filter to change the limit:

```php
add_filter( 'next_author_loop_max_authors', function () {
	return 100;
} );
```

### Privacy

- "Show users without posts" publishes the names and profiles of the users with the selected roles. Only subscribers are excluded, so be careful with roles such as shop customers
- "Users to hide" and the exclusion of subscribers only affect this list. Author archives and the REST API stay public

### Permissions

Only users who can list users (`list_users`, administrators by default) can change the role filter and "Show users without posts". For everyone else:

- The preview in the editor does not apply the role filter. The published page does
- The role settings are reset when such a block is copied to another post or restored from an older revision. Editing other parts of the same post keeps them

## Requirements

- WordPress 6.4 or later
- PHP 7.4 or later

## Installation

The repository includes `build/`, so no build step is needed.

```bash
cd wp-content/plugins
git clone https://github.com/AtsushiA/NExT-author-loop-block.git
```

Then activate **NExT Author Loop Block** on the Plugins screen.

## Development

```bash
npm install
composer install

npm start             # Development build (watch)
npm run build         # Production build
npm run lint:js       # Lint JavaScript
npm run lint:css      # Lint CSS
composer run phpcs    # Check the PHP coding standards

npm run env start     # Start the test environment (needs Docker)
npm run test:php      # PHPUnit
```

`npm run test:php` expects the plugin folder to be named `NExT-author-loop-block`.

### CI and releases

- Pushes to `main` and pull requests run the coding standards, PHPUnit (WordPress 6.4 / latest, PHP 7.4 to 8.4), the JavaScript lint and build, and Plugin Check
- `build/` is committed. When you change `src/`, commit the result of `npm run build` too
- To release, update `Version` in the main plugin file and `Stable tag` in `readme.txt`, then push a tag with the same number (e.g. `0.1.0`). This creates a release with the plugin zip attached

### Directory structure

```
NExT-author-loop-block/
├── next-author-loop-block.php   # Main plugin file (block registration)
├── includes/
│   ├── authors.php              # Author retrieval
│   ├── display.php              # Display values shared by the front end and REST
│   ├── permissions.php          # Permission checks on save and preview
│   └── rest-api.php             # REST endpoints for the editor
├── src/                         # Block sources
├── build/                       # Build output
├── languages/                   # Translations
├── tests/phpunit/               # PHPUnit tests
├── blueprint.json               # WordPress Playground (English)
├── blueprint-ja.json            # WordPress Playground (Japanese)
└── SPEC.md                      # Specification (Japanese)
```

## License

[GPL-2.0-or-later](https://www.gnu.org/licenses/gpl-2.0.html)
