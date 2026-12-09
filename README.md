# Attendance Calculator

A PHP attendance calculator with safe bunk logic, target planner, and bunk simulator. Vanilla PHP — no Composer, no database, no build step.

![PHP](https://img.shields.io/badge/PHP-8.x-777BB4?logo=php&logoColor=white)
![License](https://img.shields.io/badge/License-MIT-green)

## Features

- Updated attendance percentage calculation
- Safe bunk calculator (how many classes you can miss)
- Target attendance planner (how many classes to attend)
- Bunk simulator for upcoming classes
- 3 color palettes + dark mode
- Web Audio API sound feedback (no audio files needed)

## Tech Stack

- PHP 8.x
- HTML5, CSS3, Vanilla JavaScript
- Font Awesome 6, Tabler Icons

## Run Locally

```bash
git clone https://github.com/akshatpandey-dev/attendance-calculator.git
cd attendance-calculator
php -S localhost:8000
```
Open `http://localhost:8000` in your browser.

No database required. No Composer dependencies.

## Live Demo

🔗 [akshatpandey.cv/attendance](https://akshatpandey.cv/attendance)

## Project Structure
```
attendance-calculator/
├── index.php              # Main entry point
├── includes/
│   ├── calculate.php      # Core calculation logic
│   └── dialogues.php      # Status-based fun messages
├── assets/
│   ├── style.css          # All styles
│   └── script.js          # Frontend logic
├── README.md
├── LICENSE
└── .gitignore
```

## Screenshots

| Light Mode | Dark Mode |
|---|---|
| ![Light Mode](screenshots/light.png) | ![Dark Mode](screenshots/dark.png) |
## License

MIT © Akshat Pandey
