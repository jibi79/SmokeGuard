@echo off
cd /d "%~dp0"
set "PORT=3000"
"%~dp0\node_runtime\node-v22.12.0-win-x64\node.exe" backend\server.js
