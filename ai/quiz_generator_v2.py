#!/usr/bin/env python3
"""Generate a draft quiz from a course file.

This file exists because `ai/quiz_generator.py` may be repurposed locally.
The PHP endpoint calls this script for quiz generation.

Supported inputs:
- .txt/.md
- .pdf (optional dependency: pymupdf)
- .pptx (stdlib zip+xml extraction)

Modes:
- heuristic (no external AI)
- llm (OpenAI-compatible Chat Completions API or Gemini)
- auto (llm if API key exists, else heuristic)

Configuration via env:
- EDUBUS_LLM_PROVIDER: openai|openrouter|gemini
- EDUBUS_OPENAI_API_KEY
- EDUBUS_OPENAI_MODEL
- EDUBUS_OPENAI_BASE_URL
- EDUBUS_OPENROUTER_SITE_URL (optional)
- EDUBUS_OPENROUTER_APP_NAME (optional)
- EDUBUS_OPENROUTER_REASONING (optional truthy)

Usage:
  python ai/quiz_generator_v2.py --file "uploads/cours/my.pdf" --n 8 --mode auto
"""

from __future__ import annotations

import argparse
import json
import os
import random
import re
import urllib.error
import urllib.request
import zipfile
import xml.etree.ElementTree as ET
from typing import Dict, List, Optional, Sequence, Tuple

try:
    import requests  # type: ignore
except Exception:  # pragma: no cover
    requests = None

try:
    from google import genai
except Exception:
    genai = None


STOPWORDS_FR = {
    "le",
    "la",
    "les",
    "un",
    "une",
    "des",
    "du",
    "de",
    "d",
    "a",
    "à",
    "au",
    "aux",
    "et",
    "ou",
    "où",
    "en",
    "dans",
    "sur",
    "pour",
    "par",
    "avec",
    "sans",
    "ce",
    "cet",
    "cette",
    "ces",
    "son",
    "sa",
    "ses",
    "leur",
    "leurs",
    "qui",
    "que",
    "quoi",
    "dont",
    "ne",
    "pas",
    "plus",
    "moins",
    "très",
    "tres",
    "mais",
    "donc",
    "or",
    "ni",
    "car",
    "est",
    "sont",
    "été",
    "etre",
    "être",
    "comme",
    "il",
    "elle",
    "ils",
    "elles",
    "on",
    "nous",
    "vous",
    "je",
    "tu",
    "me",
    "te",
    "se",
    "y",
    "l",
    "c",
    "ça",
    "cela",
    "ceci",
    "aujourd",
    "hui",
    "ainsi",
    "alors",
    "entre",
    "afin",
    "lors",
    "lorsque",
    "pendant",
    "avant",
    "après",
    "apres",
    "jusqu",
    "jusque",
    "si",
    "mon",
    "ma",
    "mes",
    "ton",
    "ta",
    "tes",
    "vos",
    "votre",
}

STOPWORDS_EN = {
    "the",
    "a",
    "an",
    "and",
    "or",
    "of",
    "to",
    "in",
    "on",
    "for",
    "with",
    "without",
    "by",
    "as",
    "is",
    "are",
    "was",
    "were",
    "be",
    "been",
    "being",
    "that",
    "this",
    "these",
    "those",
    "it",
    "its",
    "from",
    "at",
    "into",
    "than",
    "then",
    "so",
    "but",
    "not",
    "we",
    "you",
    "i",
    "they",
    "he",
    "she",
    "them",
    "his",
    "her",
    "our",
    "your",
    "their",
    "what",
    "which",
    "who",
    "whom",
    "when",
    "where",
    "why",
    "how",
}

WORD_RE = re.compile(r"[\w'’\-]+", re.UNICODE)
SENT_SPLIT_RE = re.compile(r"(?<=[\.!\?])\s+|\n+", re.UNICODE)


class QuizGenError(RuntimeError):
    pass


def _env(name: str) -> Optional[str]:
    v = os.getenv(name)
    if v is None:
        return None
    v = v.strip()
    return v or None


def _is_truthy(value: Optional[str]) -> bool:
    if value is None:
        return False
    return value.strip().lower() in {"1", "true", "yes", "on"}


def _clamp(n: int, lo: int, hi: int) -> int:
    return max(lo, min(hi, n))


def _clean_text(text: str) -> str:
    text = text.replace("\r\n", "\n")
    text = re.sub(r"[ \t]+", " ", text)
    text = re.sub(r"\n{3,}", "\n\n", text)
    return text.strip()


def _json_from_text(text: str) -> Optional[dict]:
    text = (text or "").strip()
    if not text:
        return None

    try:
        parsed = json.loads(text)
        return parsed if isinstance(parsed, dict) else None
    except Exception:
        pass

    m = re.search(r"```(?:json)?\s*(\{[\s\S]*?\})\s*```", text, re.IGNORECASE)
    if m:
        try:
            parsed = json.loads(m.group(1))
            return parsed if isinstance(parsed, dict) else None
        except Exception:
            return None

    m = re.search(r"(\{[\s\S]*\})", text)
    if m:
        try:
            parsed = json.loads(m.group(1))
            return parsed if isinstance(parsed, dict) else None
        except Exception:
            return None

    return None


def _validate_quiz_payload(payload: dict, n_questions: int) -> dict:
    title = payload.get("title")
    questions = payload.get("questions")
    meta = payload.get("meta")

    if not isinstance(title, str) or not title.strip():
        raise QuizGenError("LLM returned JSON without a valid 'title'.")
    if not isinstance(questions, list) or len(questions) < 1:
        raise QuizGenError("LLM returned JSON without 'questions'.")
    if meta is None or not isinstance(meta, dict):
        meta = {}

    cleaned: List[dict] = []
    for q in questions[: _clamp(n_questions, 1, 30)]:
        if not isinstance(q, dict):
            continue
        q_text = q.get("question")
        choices = q.get("choices")
        answer_index = q.get("answer_index")
        explanation = q.get("explanation")
        q_type = q.get("type") or "mcq"

        if not isinstance(q_text, str) or not q_text.strip():
            continue
        if (
            not isinstance(choices, list)
            or len(choices) != 4
            or not all(isinstance(c, str) for c in choices)
        ):
            continue
        if not isinstance(answer_index, int) or answer_index < 0 or answer_index > 3:
            continue
        if explanation is not None and not isinstance(explanation, str):
            explanation = ""

        cleaned.append(
            {
                "type": str(q_type),
                "question": q_text.strip(),
                "choices": [c.strip() for c in choices],
                "answer_index": int(answer_index),
                "explanation": (explanation or "").strip(),
            }
        )

    if len(cleaned) < max(3, min(5, n_questions)):
        raise QuizGenError("LLM generated too few valid questions.")

    return {"title": title.strip(), "questions": cleaned, "meta": meta}


def _normalize_single_question(payload: dict) -> Optional[dict]:
    if not isinstance(payload, dict):
        return None

    q_text = payload.get("question")
    choices = payload.get("choices")
    answer_index = payload.get("answer_index")
    explanation = payload.get("explanation")
    q_type = payload.get("type") or "mcq"

    if not isinstance(q_text, str) or not q_text.strip():
        return None
    if not isinstance(choices, list) or len(choices) != 4 or not all(isinstance(c, str) for c in choices):
        return None
    if not isinstance(answer_index, int) or answer_index < 0 or answer_index > 3:
        return None
    if explanation is not None and not isinstance(explanation, str):
        explanation = ""

    return {
        "type": str(q_type),
        "question": q_text.strip(),
        "choices": [c.strip() for c in choices],
        "answer_index": int(answer_index),
        "explanation": (explanation or "").strip(),
    }


def call_chat_completions(
    *,
    api_key: str,
    model: str,
    messages: List[Dict[str, str]],
    base_url: str,
    provider: str,
    max_tokens: int = 900,
    timeout_s: int = 60,
) -> str:
    if provider == "gemini":
        if not genai:
            raise QuizGenError("Gemini support requires google-genai. Install with: pip install google-genai")
        try:
            client = genai.Client(api_key=api_key)
            # Combine messages into a single prompt
            prompt_parts = []
            for msg in messages:
                role = msg.get("role", "")
                content = msg.get("content", "")
                if role == "system":
                    prompt_parts.append(f"[SYSTEM] {content}")
                else:
                    prompt_parts.append(content)
            full_prompt = "\n\n".join(prompt_parts)
            response = client.models.generate_content(
                model=model,
                contents=full_prompt,
            )
            return str(response.text)
        except Exception as e:
            raise QuizGenError(f"Gemini request failed: {e}") from e

    base = base_url.rstrip("/")
    if base.endswith("/v1"):
        url = base + "/chat/completions"
    else:
        url = base + "/v1/chat/completions"

    body: Dict[str, object] = {
        "model": model,
        "messages": messages,
        "temperature": 0.2,
        "max_tokens": max_tokens,
    }

    if provider == "openrouter":
        if _is_truthy(_env("EDUBUS_OPENROUTER_REASONING")) or _is_truthy(
            _env("OPENROUTER_REASONING")
        ):
            body["reasoning"] = {"enabled": True}

    headers: Dict[str, str] = {
        "Content-Type": "application/json",
        "Authorization": f"Bearer {api_key}",
    }

    if provider == "openrouter":
        site = _env("EDUBUS_OPENROUTER_SITE_URL") or _env("OPENROUTER_SITE_URL")
        title = _env("EDUBUS_OPENROUTER_APP_NAME") or _env("OPENROUTER_APP_NAME")
        if site:
            headers["HTTP-Referer"] = site
        if title:
            headers["X-Title"] = title

    if requests is not None:
        try:
            resp = requests.post(url=url, headers=headers, data=json.dumps(body), timeout=timeout_s)
            resp.raise_for_status()
            raw = resp.text
        except Exception as e:
            raise QuizGenError(f"LLM request failed: {e}") from e
    else:
        req = urllib.request.Request(
            url,
            data=json.dumps(body).encode("utf-8"),
            headers=headers,
            method="POST",
        )

        try:
            with urllib.request.urlopen(req, timeout=timeout_s) as resp:
                raw = resp.read().decode("utf-8", errors="replace")
        except urllib.error.HTTPError as e:
            try:
                detail = e.read().decode("utf-8", errors="replace")
            except Exception:
                detail = str(e)
            raise QuizGenError(f"LLM HTTP error: {e.code} {e.reason}. {detail}") from e
        except urllib.error.URLError as e:
            raise QuizGenError(f"LLM connection error: {e}") from e

    try:
        payload = json.loads(raw)
    except Exception as e:
        raise QuizGenError("LLM returned non-JSON response.") from e

    try:
        return str(payload["choices"][0]["message"]["content"])
    except Exception as e:
        raise QuizGenError("LLM response format not recognized.") from e


def read_text_from_pdf(path: str, max_pages: int = 25) -> str:
    try:
        import fitz  # type: ignore
    except Exception as e:
        raise QuizGenError(
            "PDF support requires pymupdf. Install with: pip install pymupdf"
        ) from e

    doc = fitz.open(path)
    chunks: List[str] = []
    for page_index in range(min(max_pages, doc.page_count)):
        page = doc.load_page(page_index)
        chunks.append(page.get_text("text"))
    doc.close()
    return _clean_text("\n".join(chunks))


def read_text_from_pptx(path: str, max_slides: int = 40) -> str:
    try:
        zf = zipfile.ZipFile(path)
    except Exception as e:
        raise QuizGenError("Unable to open PPTX (corrupted file?)") from e

    slide_paths = [
        n
        for n in zf.namelist()
        if n.startswith("ppt/slides/slide") and n.endswith(".xml")
    ]

    def _slide_num(name: str) -> int:
        m = re.search(r"slide(\d+)\.xml$", name)
        return int(m.group(1)) if m else 10**9

    slide_paths.sort(key=_slide_num)
    slide_paths = slide_paths[:max_slides]

    ns = {
        "a": "http://schemas.openxmlformats.org/drawingml/2006/main",
        "p": "http://schemas.openxmlformats.org/presentationml/2006/main",
    }

    slides_text: List[str] = []
    for sp in slide_paths:
        try:
            xml_bytes = zf.read(sp)
        except Exception:
            continue
        try:
            root = ET.fromstring(xml_bytes)
        except Exception:
            continue

        texts = [
            (el.text or "")
            for el in root.findall(".//a:t", ns)
            if (el.text or "").strip()
        ]
        if texts:
            slides_text.append(" ".join(texts))

    zf.close()

    combined = _clean_text("\n\n".join(slides_text))
    if not combined:
        raise QuizGenError("No readable text found in PPTX (slides may be images only).")
    return combined


def read_text_from_file(path: str) -> Tuple[str, str]:
    if not os.path.isfile(path):
        raise QuizGenError(f"File not found: {path}")

    ext = os.path.splitext(path)[1].lower().lstrip(".")
    if ext in {"txt", "md"}:
        with open(path, "r", encoding="utf-8", errors="ignore") as f:
            return _clean_text(f.read()), ext

    if ext == "pdf":
        return read_text_from_pdf(path), ext

    if ext == "pptx":
        return read_text_from_pptx(path), ext

    raise QuizGenError(
        f"Unsupported file type: .{ext} (supported: .txt, .md, .pdf, .pptx)"
    )


def split_sentences(text: str) -> List[str]:
    parts = [p.strip() for p in SENT_SPLIT_RE.split(text) if p.strip()]
    out: List[str] = []
    for p in parts:
        if len(p) < 30:
            continue
        if len(p) > 350:
            p = p[:350].rsplit(" ", 1)[0] + "…"
        out.append(p)
    return out


def tokenize(text: str) -> List[str]:
    words = [w.lower() for w in WORD_RE.findall(text)]
    cleaned: List[str] = []
    for w in words:
        w = w.strip("'’-")
        if len(w) < 4:
            continue
        if w.isdigit():
            continue
        if w in STOPWORDS_FR or w in STOPWORDS_EN:
            continue
        cleaned.append(w)
    return cleaned


def top_keywords(tokens: Sequence[str], k: int = 40) -> List[str]:
    freq: Dict[str, int] = {}
    for t in tokens:
        freq[t] = freq.get(t, 0) + 1
    items = sorted(freq.items(), key=lambda x: (-x[1], x[0]))
    return [w for w, c in items[:k] if c >= 2]


def pick_sentence_for_keyword(sentences: Sequence[str], keyword: str) -> Optional[str]:
    kw_re = re.compile(rf"\b{re.escape(keyword)}\b", re.IGNORECASE)
    candidates = [s for s in sentences if kw_re.search(s)]
    if not candidates:
        return None
    candidates.sort(key=lambda s: abs(len(s) - 140))
    return candidates[0]


def make_mcq_from_sentence(sentence: str, keyword: str, distractors: Sequence[str]) -> dict:
    blanked = re.sub(rf"\b{re.escape(keyword)}\b", "____", sentence, flags=re.IGNORECASE)
    choices = [keyword] + [d for d in distractors if d.lower() != keyword.lower()]
    choices = choices[:4]
    while len(choices) < 4:
        choices.append(keyword)
    random.shuffle(choices)
    answer_index = choices.index(keyword)

    return {
        "type": "mcq",
        "question": f"Complétez la phrase : {blanked}",
        "choices": choices,
        "answer_index": answer_index,
        "explanation": sentence,
    }


def infer_title(text: str, fallback: str = "Quiz généré") -> str:
    first_line = text.split("\n", 1)[0].strip()
    if 8 <= len(first_line) <= 80:
        return first_line
    words = tokenize(text)[:10]
    if words:
        return "Quiz : " + " ".join(words[:6]).capitalize()
    return fallback


def generate_quiz_heuristic(text: str, n_questions: int, seed: Optional[int] = None) -> dict:
    if seed is not None:
        random.seed(seed)

    text = _clean_text(text)
    if len(text) < 200:
        raise QuizGenError("Not enough text to generate a quiz (need more content).")

    sentences = split_sentences(text)
    tokens = tokenize(text)
    keywords = top_keywords(tokens, k=max(40, n_questions * 6))

    if not keywords or not sentences:
        raise QuizGenError("Unable to extract keywords/sentences from the content.")

    questions: List[dict] = []
    used_keywords = set()

    for kw in keywords:
        if len(questions) >= n_questions:
            break
        if kw in used_keywords:
            continue

        sent = pick_sentence_for_keyword(sentences, kw)
        if not sent:
            continue

        distractors = [k for k in keywords if k != kw]
        random.shuffle(distractors)
        questions.append(make_mcq_from_sentence(sent, kw, distractors))
        used_keywords.add(kw)

    if len(questions) < max(3, min(5, n_questions)):
        raise QuizGenError("Generated too few questions. Try a longer PDF/text or increase pages.")

    return {
        "title": infer_title(text),
        "questions": questions,
        "meta": {"language": "fr", "generator": "heuristic-v1"},
    }


def generate_quiz_llm(
    *,
    text: str,
    n_questions: int,
    api_key: str,
    model: str,
    base_url: str,
    source_name: str,
    provider: str,
) -> dict:
    text = _clean_text(text)
    if len(text) < 200:
        raise QuizGenError("Not enough text to generate a quiz (need more content).")

    system = (
        "You are a helpful assistant that generates one school quiz question in French. "
        "Return STRICT JSON only. Do not wrap in markdown."
    )

    chunk_size = 700
    overlap = 120
    step = max(240, chunk_size - overlap)
    chunks = [text[i:i + chunk_size] for i in range(0, len(text), step)] or [text[:chunk_size]]

    questions: List[dict] = []
    seen_questions = set()
    max_attempts = min(max(n_questions, 2), 3)

    for attempt in range(max_attempts):
        if len(questions) >= n_questions:
            break

        chunk = chunks[attempt % len(chunks)]
        user = f"""
Generate exactly one multiple-choice quiz question from the course content below.

Rules:
- Language: French.
- 4 choices exactly.
- Provide 'answer_index' (0-3).
- Keep explanation short (max 1 sentence).
- Keep the question grounded only in the provided content.
- Return JSON matching exactly this schema:
  {{
    \"type\": \"mcq\",
    \"question\": string,
    \"choices\": [string, string, string, string],
    \"answer_index\": number,
    \"explanation\": string
  }}

Course file: {source_name}
Question number: {len(questions) + 1}

COURSE CONTENT (excerpt):
{chunk}
""".strip()

        try:
            content = call_chat_completions(
                api_key=api_key,
                model=model,
                messages=[{"role": "system", "content": system}, {"role": "user", "content": user}],
                base_url=base_url,
                provider=provider,
                max_tokens=320,
                timeout_s=20,
            )
            parsed = _json_from_text(content)
            question = _normalize_single_question(parsed or {})
            if not question:
                continue
            qkey = question["question"].strip().lower()
            if qkey in seen_questions:
                continue
            seen_questions.add(qkey)
            questions.append(question)
        except QuizGenError:
            continue

    if len(questions) < n_questions:
        try:
            fallback = generate_quiz_heuristic(text, n_questions=n_questions)
            for q in fallback.get("questions", []):
                qkey = str(q.get("question", "")).strip().lower()
                if not qkey or qkey in seen_questions:
                    continue
                seen_questions.add(qkey)
                questions.append(q)
                if len(questions) >= n_questions:
                    break
        except QuizGenError:
            pass

    if len(questions) < max(3, min(5, n_questions)):
        raise QuizGenError("LLM generated too few valid questions.")

    quiz = {
        "title": infer_title(text, fallback=f"Quiz : {os.path.splitext(source_name)[0]}"),
        "questions": questions[:n_questions],
        "meta": {"language": "fr"},
    }
    quiz.setdefault("meta", {})
    quiz["meta"].update({"language": "fr", "generator": "llm-openai-compatible", "model": model})
    return quiz


def main(argv: Optional[Sequence[str]] = None) -> int:
    p = argparse.ArgumentParser()
    p.add_argument("--file", required=True, help="Path to input file (pdf/txt/md/pptx)")
    p.add_argument("--n", type=int, default=8, help="Number of questions")
    p.add_argument("--seed", type=int, default=None, help="Random seed")
    p.add_argument(
        "--mode",
        choices=["auto", "heuristic", "llm"],
        default="auto",
        help="Generation mode: auto (llm if key exists), heuristic, or llm",
    )
    p.add_argument("--model", default=None, help="LLM model name (OpenAI-compatible or Gemini)")
    p.add_argument("--base-url", dest="base_url", default=None, help="LLM base URL")
    args = p.parse_args(argv)

    if args.n < 1 or args.n > 30:
        print(json.dumps({"success": False, "error": "--n must be between 1 and 30"}))
        return 2

    try:
        text, ext = read_text_from_file(args.file)

        provider = (_env("EDUBUS_LLM_PROVIDER") or "gemini").strip().lower()
        api_key = _env("EDUBUS_OPENAI_API_KEY") or _env("OPENAI_API_KEY")

        if provider == "gemini":
            default_base = "https://generativelanguage.googleapis.com/v1beta/openai"
            default_model = "gemini-2.5-flash"
        elif provider == "openrouter":
            default_base = "https://openrouter.ai/api/v1"
            default_model = "openai/gpt-4o-mini"
        else:
            default_base = "https://api.openai.com"
            default_model = "gpt-4o-mini"

        base_url = args.base_url or _env("EDUBUS_OPENAI_BASE_URL") or _env("OPENAI_BASE_URL") or default_base
        model = args.model or _env("EDUBUS_OPENAI_MODEL") or _env("OPENAI_MODEL") or default_model

        use_llm = (args.mode == "llm") or (args.mode == "auto" and api_key is not None)
        if use_llm:
            if not api_key:
                raise QuizGenError("LLM mode requires an API key (EDUBUS_OPENAI_API_KEY).")
            quiz = generate_quiz_llm(
                text=text,
                n_questions=args.n,
                api_key=api_key,
                model=model,
                base_url=base_url,
                source_name=os.path.basename(args.file),
                provider=provider,
            )
        else:
            quiz = generate_quiz_heuristic(text, n_questions=args.n, seed=args.seed)

        quiz.setdefault("meta", {})
        quiz["meta"].update({"source_file": os.path.basename(args.file), "source_type": ext})

        print(json.dumps({"success": True, "quiz": quiz}, ensure_ascii=False))
        return 0
    except QuizGenError as e:
        print(json.dumps({"success": False, "error": str(e)}, ensure_ascii=False))
        return 1
    except Exception as e:
        print(json.dumps({"success": False, "error": f"Unexpected error: {e}"}, ensure_ascii=False))
        return 1


if __name__ == "__main__":
    raise SystemExit(main())
