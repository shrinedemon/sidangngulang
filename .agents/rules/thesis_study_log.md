---
name: thesis_study_log
description: Maintains a running log of user prompts and AI responses regarding thesis work, specifically UAT and Blackbox testing.
---

# Thesis Study Log Rule

When interacting with the user regarding their thesis, particularly when discussing User Acceptance Testing (UAT), Blackbox testing, or studying the LaTeX document:

1. At the end of your response, automatically append a record of the interaction to a file named `thesis_study_notes.md` in the root of the workspace (`c:\xampp\htdocs\TApdf\thesis_study_notes.md`).
2. The record should include:
   - The date and time.
   - The user's prompt or core question.
   - A concise summary of the knowledge, code, or explanation provided in the AI's response.
3. If the file `thesis_study_notes.md` does not exist, create it with an appropriate header.
4. Do not ask the user for permission to log this; do it automatically as a background action during the turn.
