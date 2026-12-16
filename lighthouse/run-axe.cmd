@echo off
call axe %1 --save %2 --exit
echo AXE_EXITCODE=%ERRORLEVEL%
