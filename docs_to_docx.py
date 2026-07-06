from docx import Document
from pathlib import Path

files = [Path('README.md'), Path('docs/API.md'), Path('docs/DEVELOPER.md')]
output = Path('IT16LabExam2_Documentation.docx')
style_map = {'# ': 1, '## ': 2, '### ': 3, '#### ': 4}

doc = Document()
doc.add_heading('Student Record Manager Documentation', level=1)
doc.add_paragraph('Generated from project documentation files.')

def add_markdown(md_text):
    lines = md_text.splitlines()
    in_code = False
    for line in lines:
        if line.startswith('```'):
            in_code = not in_code
            continue
        if in_code:
            doc.add_paragraph(line)
            continue
        stripped = line.strip()
        if not stripped:
            doc.add_paragraph('')
            continue
        for prefix, lvl in style_map.items():
            if stripped.startswith(prefix):
                doc.add_heading(stripped[len(prefix):].strip(), level=lvl)
                break
        else:
            if stripped.startswith(('- ', '+ ')):
                doc.add_paragraph(stripped[2:].strip(), style='List Bullet')
            elif stripped.startswith('* '):
                doc.add_paragraph(stripped[2:].strip(), style='List Bullet')
            elif stripped.startswith('> '):
                doc.add_paragraph(stripped[2:].strip(), style='Intense Quote')
            else:
                doc.add_paragraph(stripped)

for path in files:
    doc.add_page_break()
    doc.add_heading(path.name, level=1)
    if not path.exists():
        doc.add_paragraph(f'File not found: {path}')
        continue
    add_markdown(path.read_text(encoding='utf-8'))

if output.exists():
    output.unlink()
doc.save(output)
print(output.resolve())
