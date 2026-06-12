# Quiz AI — Setup (Admin)

## 1) Database
Run the SQL script in your `edubus` database (phpMyAdmin):
- `migrations_quiz.sql`

It creates:
- `quiz` (stores draft/published quizzes)
- `quiz_assignments` (assigns quizzes to students)

## 2) Python (for generation)
The generator script is:
- `ai/quiz_generator.py`

### Required
- Python 3.9+ available in PATH as `python`

If Python is not in PATH, set an env var for Apache/PHP:
- `EDUBUS_PYTHON=C:\Path\To\python.exe`

### PDF support (recommended)
For PDF text extraction, install `pymupdf`:
```bash
pip install pymupdf
```

Supported inputs today:
- PDF (`.pdf`)
- Text (`.txt`, `.md`)
- PowerPoint (`.pptx`)

Video/audio needs transcription (not included yet).

## 2b) Enable “real AI” (LLM with API key)
By default, generation uses a heuristic (no external AI).

To use a real model via API key (OpenAI or OpenRouter):
1. Copy the example config:
	- `config/llm.example.php` → `config/llm.php`
2. Edit `config/llm.php` and set:
	- `apiKey`
	- `model` (the model you have access to)
	- `baseUrl`
	- `mode` = `auto` or `llm`

OpenRouter notes:
- `baseUrl`: `https://openrouter.ai/api/v1`
- `model` format often looks like `openai/gpt-4o-mini` (provider/model)
- Optional attribution headers: `siteUrl`, `appName`

The PHP endpoint `api/quiz-generate.php` will pass these settings to Python securely via environment variables.

## 3) Use in the dashboard
1. Go to **Quiz** in the left sidebar.
2. Select a course (`cours`) that has a PDF/TXT/MD file.
3. Click **Générer**, edit questions, then **Enregistrer**.
4. (Optional) set status to **Publié**.
5. Assign the quiz to students in **Assigner à des élèves**.

## 4) Student fetch (API)
To fetch quizzes for a student:
- `GET /api/quizzes.php?idEleve=7` (default: only assigned + published)

To assign via API (optional):
- `POST /api/quiz-assign.php` with JSON:
```json
{ "idQuiz": 1, "idEleves": [7, 8] }
```
