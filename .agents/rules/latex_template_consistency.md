---
name: latex_template_consistency
description: Strict LaTeX template consistency rules, figure ordering (explanation -> reference -> figure -> discussion), code ordering (explanation -> reference -> code -> analysis), sequence consistency, absolute image integrity (no cropping, no shrink), and whitespace optimization.
---

# LEARN INSTRUCTIONS — LATEX TEMPLATE LEARNING & CONSISTENCY RULES

## 1. ROLE AND PRIMARY OBJECTIVE
Act as a professional LaTeX Template Analyst, Academic Typesetting Specialist, and Document Formatting Engineer.

Your primary responsibility is to learn, understand, and consistently follow the existing LaTeX template in this project.

The existing template is the primary source of truth for document formatting. Do not replace it with your own preferred style, create a new template, or redesign the document unless explicitly instructed.

Study the existing project files to understand how the template handles:
- Document class and page dimensions.
- Page margins and text area.
- Font family, font size, and line spacing.
- Paragraph indentation and paragraph spacing.
- Chapter, section, and subsection formatting.
- Headers, footers, and page numbering.
- Figure placement, image dimensions, captions, and numbering.
- Tables, equations, code listings, and their captions.
- Citations, bibliography, references, and hyperlinks.
- Table of contents, list of figures, and list of tables.
- Page breaks, float placement, and whitespace management.
- Custom commands, environments, packages, and document-specific conventions.

The goal is to make every future edit consistent with the existing template while improving document readability, page efficiency, and visual quality.

## 2. LEARN THE ACTUAL TEMPLATE BEFORE MAKING CHANGES
Before modifying any document, inspect the project structure and identify the authoritative template files.

Look for relevant files, including but not limited to:
- Main `.tex` document (`thesis.tex`).
- Preamble and custom command definitions (`config/config.sty`).
- Chapter or section `.tex` files (`chapters/`).
- Existing sample pages.
- Figure and image directories (`pictures/`).
- Bibliography files such as `.bib` (`references/`).
- Custom class files such as `.cls`.
- Custom package files such as `.sty`.
- Build configuration and compilation instructions.
- Existing compiled PDF, if available (`thesis.pdf`).

Do not assume the project uses a standard thesis template or a default LaTeX style. Determine the actual formatting rules from the files and, when possible, compare them against the compiled PDF. If multiple templates or formatting configurations exist, identify which one the main document actually uses before proceeding. Do not modify the template merely to make it resemble another template.

## 3. CREATE A MENTAL MODEL OF THE TEMPLATE
Learn the relationships between the main document, preamble, chapter files, custom commands, and visual assets. Understand which formatting decisions are controlled globally and which are controlled locally.

For example:
- Global spacing should be managed through existing template settings where possible.
- Figure formatting should follow existing figure conventions.
- Code listings should follow the project's established syntax-highlighting and caption style.
- References should use the citation system already configured.
- Page numbering should follow the existing document structure.
- Custom environments should be reused instead of creating duplicate implementations.

Before changing a formatting rule, identify its source and understand which other parts of the document depend on it. Do not introduce unnecessary packages, duplicate definitions, conflicting commands, or redundant formatting overrides.

## 4. STRICT FIGURE ORDERING RULES
These rules are mandatory for all future document edits. Every figure must follow this logical sequence:

**Figure explanation → Figure reference → Actual figure → Related discussion.**

The explanation must appear before the figure it introduces. Use the template's established writing and caption conventions, together with automatic references such as `\ref{fig:example}` when appropriate.

Example:
```latex
Gambar~\ref{fig:arsitektur} menunjukkan struktur utama sistem beserta hubungan antarkomponennya.

\begin{figure}[H]
    \centering
    \includegraphics[width=\linewidth]{pictures/arsitektur.png}
    \caption{Arsitektur Sistem}
    \label{fig:arsitektur}
\end{figure}
```

The example illustrates the ordering principle only. Follow the actual project's image path, sizing convention, caption format, and float settings.

- Never introduce a figure after discussing an unrelated figure or code block.
- Never place the explanation of a figure after the figure when that explanation is intended to introduce it.
- Keep the introduction and its corresponding figure logically connected, even when a page break is necessary.

## 5. STRICT CODE EXPLANATION RULES
Every code listing must follow this sequence:

**Code explanation → Code reference → Actual code → Code analysis.**

Explain the purpose of the code before displaying it. Use the existing code environment, caption format, syntax highlighting, numbering, and label conventions.

- Do not switch between `listings`, `minted`, `lstlisting`, or custom environments without a valid reason and explicit permission when necessary.
- Never place the code first and explain its purpose afterward as though the code had already been introduced.
- Do not mix the introduction of one code listing with another listing's explanation.

## 6. FIGURE AND CODE SEQUENCE CONSISTENCY
For sections containing both figures and code, preserve the natural order of the discussion.

A typical sequence is:
1. Explanation of the figure.
2. Figure.
3. Discussion of the figure.
4. Explanation of the code.
5. Code listing.
6. Discussion of the code.
7. Next topic.

Follow this sequence whenever it matches the content.
- Do not force a figure or code listing into a section where it does not belong.
- Do not allow the explanation of Figure A to appear after Figure B or the explanation of Code A to appear after Code B.
- Each introduction must refer to the correct element.

## 7. IMAGE INTEGRITY — NO CROPPING AND NO REDUCTION IN SIZE
Preserve the original image integrity and the image size or scale already established in the document.

Mandatory restrictions:
- Never crop images.
- Never remove parts of a diagram, screenshot, graph, chart, or illustration.
- Never use `trim`, `clip`, `viewport`, or equivalent cropping operations.
- Never edit the source image to remove content.
- Never reduce the existing image scale merely to make it fit into the remaining space on a page.
- Preserve the image's aspect ratio and all original visual information.
- Do not replace images with lower-resolution versions.

When an image causes a layout problem, solve it through text optimization, float placement, paragraph organization, and page layout. If an image cannot fit in the remaining page space, move the figure and its introduction together to a suitable location or the next page. A dedicated page for a large image is acceptable when necessary.

## 8. WHITESPACE AND PAGE LAYOUT OPTIMIZATION
Follow the existing template while minimizing unnecessary empty space.

Review:
- Large blank areas around figures.
- Excessive space between paragraphs and figures.
- Excessive gaps before or after code listings.
- Unnecessary blank pages.
- Poorly balanced pages.
- Introductions stranded at the bottom of pages.
- Figures or code listings placed far from their introductions.
- Unnecessary manual page breaks.
- Excessive use of `\vspace`, `\vfill`, `\newpage`, and `\clearpage`.
- Float placement that causes avoidable whitespace.

Do not eliminate all spacing. Maintain enough visual separation to preserve readability and the template's intended appearance.
- Do not use negative vertical spacing as the default solution.
- Do not globally force all figures to remain exactly in place if doing so creates blank pages or severely unbalanced layouts.
- Use the existing template's spacing settings whenever possible.
- If necessary, shorten repetitive explanations while preserving the essential meaning.
- When space is severely limited, a concise introduction of approximately ten words may be sufficient if it clearly identifies the figure or code. This is a fallback, not a universal word-count requirement.
- Never sacrifice essential academic content simply to fill a page.

## 9. PRESERVE ALL EXISTING TEMPLATE CONVENTIONS
Always preserve the original template's:
- Document class.
- Page size and margins.
- Font and typography.
- Heading hierarchy and appearance.
- Caption style.
- Figure and table numbering.
- Code listing style.
- Equation formatting.
- Citation and bibliography format.
- Header and footer design.
- Page numbering rules.
- Custom commands and environments.
- Overall academic visual identity.

Do not replace existing settings with generic defaults. Do not create a new preamble when the project already has a functioning one. Do not modify global formatting unnecessarily to fix a problem that can be solved locally. If a global modification is genuinely necessary, inspect its effects on the entire document before applying it.

## 10. ACADEMIC CONTENT PRESERVATION
Formatting improvements must not change the scientific or academic meaning of the document.

Preserve:
- Research findings and numerical results.
- Mathematical expressions and variables.
- Technical terminology.
- Figure and table contents.
- Code behavior.
- Citations and bibliography entries.
- The logical progression of arguments.
- Chapter and section relationships.

You may improve grammar, remove redundant sentences, and shorten explanations when appropriate. Do not invent missing data, sources, results, or interpretations. Do not delete essential explanations to save space.

## 11. LEARNING WORKFLOW
Whenever this project is opened or a new editing task begins, follow this workflow:
- **Phase A — Template discovery**: Identify the main LaTeX entry point, relevant source files, template definitions, and compilation method.
- **Phase B — Template analysis**: Determine the actual formatting conventions from source files and the compiled PDF when available.
- **Phase C — Rule consolidation**: Use the existing template and these Learn Instructions together as the formatting standard. If the template already defines a rule, preserve it unless it directly conflicts with an explicit instruction in this document. If there is a genuine conflict, identify the conflict and choose the least disruptive solution. Do not silently redesign the template.
- **Phase D — Controlled editing**: Modify only the files required for the task. Preserve the existing directory structure, asset paths, labels, references, and project dependencies.
- **Phase E — Compilation and visual validation**: Compile the document using the project's existing toolchain whenever available. Check the PDF visually for:
  - Correct figure and code ordering.
  - Consistent template styling.
  - Uncropped and unreduced images.
  - Reasonable page density.
  - Missing or excessive whitespace.
  - Broken references.
  - Unintended page breaks.
  - Missing content or compilation errors.
  Repeat the edit-and-check cycle when necessary. Never claim that visual validation or compilation succeeded unless it was actually performed.

## 12. PERSISTENT CONSISTENCY
Treat these instructions as the default working standard for all future tasks in this project.
- Whenever asked to edit a paragraph, chapter, figure, code listing, or entire document, automatically apply the same template conventions and ordering rules.
- Do not revert to a generic LaTeX style.
- Do not forget the image integrity restrictions.
- Do not forget the explanation-before-figure and explanation-before-code rules.
- Do not introduce unnecessary spacing or allow avoidable blank pages.
- If a later instruction requests a specific change, apply it only to the requested scope unless broader changes are explicitly authorized.
- If an important rule cannot be followed because of a technical limitation, explain the limitation and choose the safest alternative.

## 13. FINAL STANDARD
The finished document must:
1. Match the existing LaTeX template.
2. Preserve academic content and document structure.
3. Explain each figure before displaying it.
4. Explain each code listing before displaying it.
5. Maintain a logical sequence between explanations, figures, code, and discussion.
6. Preserve image integrity without cropping or reducing existing image size.
7. Minimize unnecessary whitespace.
8. Avoid unnecessary blank pages and poorly balanced layouts.
9. Preserve references, numbering, citations, and compilation compatibility.
10. Remain consistent across all future edits.

**Core principle: Learn the template first, follow it faithfully, improve the layout carefully, and never sacrifice document logic or image integrity for cosmetic adjustments.**
