# MAGICOR: બાકી કામ અને પ્રશ્નો

તારીખ: 4 ડિસેમ્બર 2026

આ project demo / simulation છે. બધી રકમ demo credits છે, સાચા USDT નથી.

**પ્રશ્નોની સ્થિતિ:** ભાગ 4 ના 21 પ્રશ્નોમાંથી C1 નો જવાબ મળી ગયો છે, 20 બાકી છે (4 ડિસેમ્બર 2026). કોઠામાં A1, M2 જેવા નંબર એ પ્રશ્નોના છે. ત્યાં સુધી app "હમણાં" લખેલી રીતે ચાલશે.

---

## 1. દરેક module ની સ્થિતિ

| # | Module | સ્થિતિ | ખુલ્લા પ્રશ્નો |
|---|--------|--------|----------------|
| 1 | Register, Login, ID Activation | બની ગયું. Password reset નો email હજી મોકલાતો નથી | A1, A2, A3 |
| 2 | User Dashboard અને Profile | બની ગયું. પોતાનો photo upload નથી | D1 |
| 3 | Admin Dashboard | બની ગયું | – |
| 4 | User Management | View, Deactivate, Delete બની ગયું. Edit અને Restore નથી | U1, U2 |
| 5 | Circle 1 થી 15, Recycle, Placement | બની ગયું | – |
| 6 | Magic Table 1 થી 15 | બની ગયું, પણ અમુક નિયમ નક્કી નથી | M1, M2, M3, M4 |
| 7 | Referral (Sponsor, Directs, Downline) | બની ગયું | – |
| 8 | Demo Wallet | Balance અને history બની ગયું. Deposit અને Withdraw buttons કામ કરતાં નથી | W1, W2 |
| 9 | Club Fund અને વહેંચણી | બની ગયું. તમારા data પર પહેલી વહેંચણી બાકી છે | F1 |
| 10 | Direct Referral Incentive | બની ગયું | – |
| 11 | Value Back Bonus | બની ગયું | V1 |
| 12 | Royalty | બની ગયું | – |
| 13 | Salary | બની ગયું | S1, S2 |
| 14 | Company Account | બની ગયું | – |
| 15 | Reports અને Activity | Circle reports અને ledger CSV બની ગયાં. બીજાં downloads નથી | R1 |
| 16 | Admin Settings | **બન્યું નથી.** તમારા કહેવાથી હમણાં બાકી રાખ્યું (4 ડિસેમ્બર 2026), menu માં "Soon" | T1 |
| 17 | Notifications | Bell થી activity ખૂલે છે. ન વાંચેલાની સંખ્યા નથી | N1 |
| 18 | Blockchain Testnet (Mock USDT, MetaMask) | **બન્યું નથી.** MetaMask login તમારા કહેવાથી કાઢ્યું હતું | B1 |

---

## 2. Admin માટે બાકી functionality

### જરૂરી
- [ ] **Settings page (હમણાં બાકી રાખ્યું છે).** હમણાં Direct Referral ના ટકા અને maximum જ admin panel માંથી બદલાય છે. નવા user ના demo credits, Value Back, Royalty અને Salary ના આંકડા code (`config/magicor.php`, `.env`) માં છે.
- [ ] **Password reset ના email.** હમણાં email મોકલાતો નથી, ફક્ત `storage/logs/laravel.log` માં લખાય છે. Mail account ની વિગત જોઈશે.
- [ ] **Club Fund ની પહેલી વહેંચણી.** Admin → Club Fund → "Distribute everything due". એક વાર ચૂકવ્યા પછી પાછું ખેંચાતું નથી.

### વધારાની (જોઈએ તો)
- [ ] User ની વિગત બદલવી (નામ, email) અને user નો password reset કરવો
- [ ] Admin panel માંથી નવો user ઉમેરવો
- [ ] Delete કરેલા user ને પાછો લાવવો
- [ ] Users, placements અને bonus ની યાદી Excel / PDF માં download (હમણાં ફક્ત ledger ની CSV છે)
- [ ] તારીખ પ્રમાણે income અને joining નો report, chart સાથે
- [ ] ખોટી demo entry ઉલટાવવી (reversal). આ માટે નિયમ જોઈએ: રકમ સાથે બેસેલી ID નું શું થાય?
- [ ] Admin એ શું કર્યું એની નોંધ (કોને deactivate કર્યો, ક્યારે settings બદલ્યાં)
- [ ] એકથી વધુ admin અને અલગ અલગ અધિકાર

---

## 3. User માટે બાકી functionality

### જરૂરી
- [ ] **Deposit button.** હમણાં "Not available yet in this demo" સંદેશ જ આવે છે (પ્રશ્ન W1).
- [ ] **Withdraw button.** એ જ સ્થિતિ (પ્રશ્ન W2).
- [ ] **Password ભૂલી જાય તો email.** Page છે, પણ email પહોંચતો નથી.

### વધારાની (જોઈએ તો)
- [ ] પોતાનો profile photo upload. હમણાં બધાની એક જ image છે.
- [ ] Notifications: position ભરાય, recycle પૂરું થાય કે bonus મળે ત્યારે સંદેશ, અને ન વાંચેલાની સંખ્યા
- [ ] પોતાની wallet history download
- [ ] ગુજરાતી / હિન્દી ભાષા. હમણાં આખી site English માં છે.
- [ ] Help અથવા support page

---

## 4. Module પ્રમાણે પ્રશ્નો

★ એટલે developer ની સલાહ. **હમણાં** એટલે જવાબ ન મળે ત્યાં સુધી app શું કરે છે. જવાબ મળે ત્યારે "બાકી" ની જગ્યાએ a, b કે c લખવું.

### Register, Login, Activation

**A1. Sponsor એ register કર્યું હોય પણ ID activate ન કરી હોય, તો નવો member activate કરી શકે?**
- (a) ★ ના, sponsor activate કરે ત્યાં સુધી રાહ જુએ
- (b) હા, એની ID ઉપરના જે sponsor પાસે board હોય એની પાસે જાય
- (c) હા, રકમ Company Account માં જાય
- હમણાં: (a)
- **જવાબ:** બાકી

**A2. નવા user ને activate કરવા 5 demo credits આપોઆપ મળે છે. એમ જ રાખવું?**
- (a) ★ હા
- (b) ના, admin હાથે આપે
- હમણાં: (a)
- **જવાબ:** બાકી

**A3. Register પછી email ચકાસવો (verification) ફરજિયાત રાખવો?**
- (a) ★ demo માટે ના
- (b) હા. આ માટે mail account જોઈશે
- હમણાં: (a)
- **જવાબ:** બાકી

### Dashboard અને Profile

**D1. દરેક user પોતાનો photo મૂકી શકે?**
- (a) હા
- (b) ★ ના, એક જ image રાખવી
- હમણાં: (b)
- **જવાબ:** બાકી

### User Management

**U1. Delete કરેલા user ને admin પાછો લાવી શકે?**
- (a) ★ હા, Restore button
- (b) ના
- હમણાં: (b)
- **જવાબ:** બાકી

**U2. Delete કરેલા user નો email ફરી નવું account બનાવવા વાપરી શકાય?**
- (a) હા
- (b) ★ ના, જૂનો હિસાબ એ email સાથે જોડાયેલો છે
- હમણાં: (b)
- **જવાબ:** બાકી

### Circle

**C1. Circle 15, Recycle 1 ની Position 1 અને 2 ની રકમ (81,920 + 81,920) ક્યાં જાય?**
- **જવાબ (4 ડિસેમ્બર 2026):** બંને રકમ circle owner ની income. Circle 15 પછી auto upgrade બંધ, recycle ચાલુ રહે.
- **સ્થિતિ:** app માં લાગુ થઈ ગયું

### Magic Table

**M1. Table કયા ક્રમમાં ભરાય?**
- (a) ★ આખી platform માં જે table પહેલાં ખૂલી એ પહેલાં ભરાય
- (b) બીજો ક્રમ (લખો)
- હમણાં: (a)
- **જવાબ:** બાકી

**M2. દરેક level ની પહેલી ID ને બેસવા માટે કોઈ ખુલ્લી table હોતી નથી. એ રકમ ક્યાં જાય?** હમણાં Table 1 ના 5 અને Table 2 ના 10, કુલ 15 demo USDT અટકેલા છે.
- (a) ★ Company Account
- (b) Club Fund
- (c) અટકેલી રહે
- હમણાં: (c)
- **જવાબ:** બાકી

**M3. Activation Fund કોની ID activate કરે, અને ક્યારે?** ![alt text](image.png)PDF માં ફક્ત "to activate new IDs" લખ્યું છે. હમણાં 5 demo USDT જમા છે.
- (a) Admin પસંદ કરે એ pending user ની ID activate થાય
- (b) સૌથી પહેલાં register થયેલા pending user ની ID આપોઆપ activate થાય
- (c) બીજો નિયમ (લખો)
- હમણાં: ફક્ત જમા થાય છે
- **જવાબ:** બાકી

**M4. Table નો owner inactive હોય તો Position 3 ની income એને મળે?**
- (a) હા
- (b) ★ ના, Company Account માં જાય
- હમણાં: (a), સ્થિતિ તપાસાતી નથી
- **જવાબ:** બાકી

### Demo Wallet

**W1. Deposit button શું કરે?**
- (a) ★ Demo credits ઉમેરે, દિવસની મર્યાદા સાથે. મર્યાદા લખો, દા.ત. 5
- (b) Admin ને demo credits ની વિનંતી મોકલે
- (c) Button કાઢી નાખવું
- હમણાં: ફક્ત સંદેશ
- **જવાબ:** બાકી

**W2. Withdraw button શું કરે?**
- (a) ★ Demo વિનંતી બને અને admin મંજૂર કે નામંજૂર કરે. કોઈ સાચી રકમ જતી નથી
- (b) Button કાઢી નાખવું
- હમણાં: ફક્ત સંદેશ
- (a) હોય તો ઓછામાં ઓછી રકમ લખો. Poster માં Value Back માટે 5 USDT છે, બીજી incomes માટે કંઈ લખ્યું નથી.
- **જવાબ:** બાકી

### Club Fund

**F1. પહેલી વહેંચણી ક્યારે કરવી?** હમણાં જમા 30 demo USDT છે. અત્યારે કરીએ તો 10.50 ચૂકવાય અને 19.50 fund માં રહે.
- (a) ★ હમણાં, admin button થી
- (b) બીજી તારીખે (લખો)
- **જવાબ:** બાકી

### Value Back Bonus

**V1. Poster માં નથી કે કેટલી વાર વહેંચવું. રોજ બરાબર છે?**
- (a) ★ રોજ. ન વહેંચાયેલી રકમ આગલા દિવસમાં જાય
- (b) દર અઠવાડિયે
- (c) દર મહિને
- હમણાં: (a)
- **જવાબ:** બાકી

### Salary

**S1. એકવાર લાયક થયા પછી લાયક જ રહે?**
- (a) ★ હા, Direct Referral ની જેમ
- (b) ના, દર મહિને ફરી ગણવું
- હમણાં: (a)
- **જવાબ:** બાકી

**S2. જે 5 (કે 15) directs ના પોતાના 15-15 directs જોઈએ, એ બધા એક જ સમયે active હોવા જોઈએ?**
- (a) ★ હા, પહેલી વાર લાયક થતી વખતે બધા active હોવા જોઈએ
- (b) ના, દરેકે ક્યારેય 15 પૂરા કર્યા હોય તો ચાલે
- હમણાં: (a)
- **જવાબ:** બાકી

### Reports

**R1. કયા reports download કરવા છે, અને કયા format માં?** દા.ત. Users, Income, Placements, Bonus; Excel કે PDF.
- હમણાં: ફક્ત ledger, CSV માં
- **જવાબ:** બાકી

### Settings

**T1. Admin કઈ કઈ settings બદલી શકે?**
- (a) ★ નવા user ના demo credits, Value Back, Royalty અને Salary ના ટકા અને maximum
- (b) (a) + site નું નામ, logo અને notice
- (c) બીજું (લખો)
- **જવાબ:** બાકી

### Notifications

**N1. User ને સંદેશ ક્યાં મળે?**
- (a) ★ ફક્ત website ની અંદર, bell પર સંખ્યા સાથે
- (b) Email પણ
- (c) જરૂર નથી
- **જવાબ:** બાકી

### Blockchain Testnet

**B1. BNB Testnet, Mock USDT અને MetaMask જોઈએ છે?** શરૂઆતની યાદીમાં હતું. આમાં પણ સાચા USDT નહીં હોય.
- (a) ★ હમણાં નહીં, પહેલાં બાકીનું પૂરું કરવું
- (b) હા
- **જવાબ:** બાકી

---

## 5. Website online મૂકતા પહેલાં

- [ ] Admin અને demo users ના સાદા passwords બદલવા
- [ ] `.env` માં `APP_ENV=production` અને `APP_DEBUG=false` કરવું
- [ ] Domain, hosting અને HTTPS
- [ ] Mail account (SMTP)
- [ ] Server પર cron: `* * * * * cd /path/to/magicor && php artisan schedule:run`. આના વગર રોજની વહેંચણી આપોઆપ નહીં થાય.
- [ ] Database નો રોજનો backup
- [ ] બધા tests ફરી ચલાવવા: `php artisan test`

**Posters માં સુધારવાનું:**
- Salary નો કુલ આંકડો 10,750 છે, નક્કી થયા પ્રમાણે 17,500 હોવો જોઈએ.
- Club Fund ના ટકાનો સરવાળો 95 થાય છે. Company Account ના 5% લખવાના બાકી છે.

**સાચા પૈસા વિશે:** સાચા USDT નું deposit, withdrawal કે payout આ project નો ભાગ નથી. Simple Report પણ આ plan ને high-risk કહે છે અને લખે છે કે બધી income નવા members જોડાવા પર આધાર રાખે છે. સાચા પૈસા વિચારતા પહેલાં વકીલની સલાહ જરૂરી છે.

---

## 6. જવાબ મળે ત્યારે પહેલાં આ

1. **M2, M3, M4:** Magic Table ના નિયમ. 15 demo USDT અટકેલા છે અને Activation Fund વપરાતું નથી.
2. **W1, W2:** Deposit અને Withdraw. User ને buttons દેખાય છે પણ ચાલતાં નથી.
3. **T1:** Settings. હમણાં બાકી રાખ્યું છે.

નક્કી થઈ ગયેલા નિયમો `docs/PENDING_BUSINESS_RULES.md` માં છે, અને કયા module માં શું બન્યું એ `docs/REQUIREMENTS.md` માં.
