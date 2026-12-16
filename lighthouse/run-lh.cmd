@echo off
set CHROME_PATH=C:\Program Files\Google\Chrome\Application\chrome.exe
set URL=%1
set OUT=%2
call lighthouse %URL% --chrome-flags="--headless=new --no-sandbox --disable-gpu" --output=json --output-path=%OUT% --only-categories=performance,accessibility,best-practices,seo --quiet
echo EXITCODE=%ERRORLEVEL%
