Nurse shifts manager.

Not for shifts iterations. Spanish only for now. Requires http server with php enabled for storage handling.
Open index.html in local browser for a quick preview (with missing save or load functions)
Use the docker compose template for headless and super simple all-in-one apache-php server deploy. 
No interface, no config options. Only compose file setup is needed. Or use your existing httpd service.

For aio webserver setup:

Edit the compose file.
Set the http port and your prefered volumes/binds paths on the docker-compose file, save and deploy the container.

Copy all files and folders, into your host bind paths.
Keep the filenames and folder structure untouched.
Set permissions to the host folders:
- chown -R 33:33 for the "root level" /data folder
- chmod -R 775 for both /data and /html 

Restart container. Now you have a running system with empty shifts at your http://IP:PORT server. 
Go to URL and check if works.

Prepare your shifts file (cartelera):
First, write the desired shifts cycle into empty xlsx/csv template fiile attached. 
Fill 24 weeks / 24 workers with a few shifts at least for each week and nurse.
XLSX is the recommended file to use (human friendly edition with Excel/Libre/Open office)

Use only M, T or N (or empty) for shifts marking, ignoring "auto-totalyzer" columns.

M for morning shift (08 -> 15h, 7 hours journey)
T for evening shift (15h -> 22h, 7 hours)
N for night shift (22h -> 08h next day, 10 hours)
Leave empty for free days.

Save changes to xlsx or export to a csv file, at your own: the system can read both if you followed instructions above properly.

Go to your http://IP:PORT running server.
Load your shifts xlsx/csv file: [CARGAR]
The system reads the 24w saved shifts cycle and extends it to entire 2027 year (52 weeks). 
First shift of the nurse 01 on the file will start aligned (ENTIRE 1st WEEK of year) to 2027 JAN-1, but it can be changed to any date, or begin aligned to any nurse assignment period, or both.
A new 24w cycle restarts at the next day of the last day of previous cycle, and again... up to 31/12/27

   [ 1/1/27 ------------------------------------------------------------------ 31/12/27]
   
   | WEEK 1____________________________________________________________________WEEK 52 |
   
   | 1st cycle 24w         |     | 2nd cycle 24w         |     | 3rd cycle remainimg 4w]
   
   [ 1st shf  ... last shf ] --> [ 1st shf  ... last shf ] --> [ 1st shf  ... last shf ]

Alignment explanation:

   <img width="658" height="544" alt="image" src="https://github.com/user-attachments/assets/c8b96f8e-7003-4b0b-9ec2-dc94371b682c" />

   <img width="587" height="127" alt="image" src="https://github.com/user-attachments/assets/b61c0ebb-ee32-49b3-b2e1-5fecbd00dbb1" />

   <img width="368" height="193" alt="image" src="https://github.com/user-attachments/assets/ae068080-9bb0-45d2-b20c-a2df16e3a1f7" />

   <img width="294" height="153" alt="image" src="https://github.com/user-attachments/assets/39b5be4b-6f5c-426c-bc53-8dad6521376e" />

You can load and manage up to 3 different shifts files, and swap between them.

Avaliable customizations:
Nurse's names, groups, additional freedays (LDs), holydays (VAC), shifts swapping compatibility checks between nurses.

========================================================================================================

Functional, but coded for test and learning purposes only. Feel free to make any workaround at your own.
This manager was designed for specific service requeriments, using exclusive params and conditions to make ir work. 
Some html changes or adaptations may break the system functionality.

Coded using Gemini AI. 
Original workflows, functions and enhacements (bugs and mistakes too), designed by my own BI (brain included)
Enjoy it, if you want.
