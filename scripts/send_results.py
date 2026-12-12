"""Send this build's reports only to the checked-out application's commit author."""
import os, re, smtplib, ssl, subprocess, xml.etree.ElementTree as ET
from email.message import EmailMessage
from pathlib import Path

if not os.environ.get('SMTP_USERNAME') or not os.environ.get('SMTP_PASSWORD'):
    raise SystemExit('Jenkins gmail-smtp credential is empty. Save the Gmail username and app password before retrying.')

recipient = subprocess.check_output(['git','log','-1','--format=%ae'],text=True).strip()
if not re.fullmatch(r"[A-Za-z0-9.!#$%&'*+/=?^_`{|}~-]+@[A-Za-z0-9-]+(?:\.[A-Za-z0-9-]+)+",recipient):
    raise SystemExit('Commit author does not have a valid email address')
if recipient.lower().endswith('@users.noreply.github.com'):
    raise SystemExit('Commit author email is private/noreply. Set a deliverable email in the commit and push again.')
sha=subprocess.check_output(['git','rev-parse','HEAD'],text=True).strip()
status=os.environ['BUILD_RESULT']
number=os.environ['BUILD_NUMBER']
summary='Test stage did not produce a report; inspect the Jenkins console.'
report=Path('reports/junit.xml')
if report.exists():
    tree=ET.parse(report).getroot()
    suites=[tree] if tree.tag=='testsuite' else tree.findall('testsuite')
    counts={k:sum(int(s.get(k,0))for s in suites)for k in ['tests','failures','errors','skipped']}
    summary=', '.join(f'{key}: {value}'for key,value in counts.items())
message=EmailMessage()
message['From']=os.environ['SMTP_USERNAME']
message['To']=recipient
message['Subject']=f'{status}: Assignment 3 SP23-BAI-057 #{number}'
message.set_content(f'Assignment 3 - Hussain Raza / SP23-BAI-057\nBuild result: {status}\n{summary}\nApplication commit: {sha}\nBuild: {os.environ["BUILD_URL"]}\nApplication: http://13.211.117.27:8090/\n\nThe attached reports contain the headless Chrome Selenium results.\nRecipient obtained from git log -1 --format=%ae, with no recipient fallback or fixed collaborator address.\n')
for name,subtype in [('junit.xml','xml'),('test-results.html','html')]:
    path=Path('reports')/name
    if path.exists():message.add_attachment(path.read_bytes(),maintype='text' if subtype=='html' else 'application',subtype=subtype,filename=name)
with smtplib.SMTP('smtp.gmail.com',587,timeout=30)as smtp:
    smtp.ehlo();smtp.starttls(context=ssl.create_default_context());smtp.ehlo()
    smtp.login(os.environ['SMTP_USERNAME'],os.environ['SMTP_PASSWORD'])
    smtp.send_message(message)
print(f'Gmail accepted test-results email to commit author {recipient}; commit {sha}')
