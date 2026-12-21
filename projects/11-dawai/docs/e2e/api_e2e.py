import json, urllib.request, uuid, sys
API = "http://127.0.0.1:8111/api/v1"
def call(method, path, token=None, body=None, q=""):
    data = json.dumps(body).encode() if body is not None else None
    req = urllib.request.Request(API + path + q, data=data, method=method)
    req.add_header("Accept", "application/json"); req.add_header("Content-Type", "application/json")
    if token: req.add_header("Authorization", "Bearer " + token)
    try:
        with urllib.request.urlopen(req) as r: return r.status, json.loads(r.read() or b"{}")
    except urllib.error.HTTPError as e:
        return e.code, json.loads(e.read() or b"{}")
def login(phone):
    s, d = call("POST", "/auth/login", body={"phone": phone, "password": "password"}); assert s == 200, (s, d); return d["token"], d["user"]
rows = []
def step(n, who, what, ok, detail):
    rows.append((n, who, what, "✅" if ok else "❌", detail)); print(n, "OK" if ok else "FAIL", detail)

pharm, pu = login("0590000003"); owner, ou = login("0590000002")
ownerB, obu = login("0591100001"); patient, _ = login("0590000004")
# 1 catalog full pull with cursor
cur, pages, meds, bats = None, 0, set(), set()
while True:
    s, d = call("GET", "/pharmacy/catalog", pharm, q="?limit=200" + (f"&cursor={cur}" if cur else "")); pages += 1
    meds |= {m["id"] for m in d["medicines"]}; bats |= {b["id"] for b in d["batches"]}
    cur = d["next_cursor"]
    if not d["has_more"] or pages > 20: break
step(1, "صيدلي", "سحب الكتالوج كاملاً بالمؤشر", pages < 20 and len(meds) == 300, f"{pages} صفحات، {len(meds)} دواء، {len(bats)} دفعة لصيدليته")
# 2 FEFO across lots (expected allocation computed from the pharmacy's own lots)
s, d = call("GET", "/pharmacy/batches", pharm)
fefo = [b for b in d["data"] if b["batch_no"].startswith("FEFO-")]
med = fefo[0]["medicine_id"]
def lots_of(tok):
    s, l = call("GET", "/pharmacy/batches", tok, q=f"?medicine_id={med}")
    return l["data"]
def usable(lots):
    return sorted([b for b in lots if b.get("days_to_expiry", 0) >= 0 and b["quantity"] - b.get("reserved_qty", 0) > 0], key=lambda b: (b["expiry_date"], b["id"]))
before = usable(lots_of(pharm))
first = before[0]; want = first["quantity"] - first.get("reserved_qty", 0) + 2
second = before[1]
exp_total = (want - 2) * first["sale_price_minor"] + 2 * second["sale_price_minor"]
u1 = str(uuid.uuid4())
disp = {"client_uuid": u1, "dispensed_at": "2026-12-21T08:00:00Z", "created_offline": True, "payment_method": "cash",
        "items": [{"medicine_id": med, "quantity": want, "unit_price_minor": 0}]}
s, d = call("POST", "/pharmacy/dispenses/batch", pharm, {"dispenses": [disp]})
r = d["results"][0]
after = {b["id"]: b["quantity"] for b in lots_of(pharm)}
step(2, "صيدلي", f"صرف {want} علبة تغطي دفعتين (والسعر المرسل من الجهاز 0)",
     r["status"]=="created" and after[first["id"]]==first["quantity"]-(want-2) and after[second["id"]]==second["quantity"]-2 and r["total_minor"]==exp_total,
     f"{r['number']}: الأقرب انتهاءً {first['batch_no']} ({first['expiry_date']}) {first['quantity']}→{after[first['id']]}، ثم {second['batch_no']} ({second['expiry_date']}) {second['quantity']}→{after[second['id']]}؛ الإجمالي {r['total_minor']/100:.2f} ₪ من أسعار الدفعات")
s, d = call("POST", "/pharmacy/dispenses/batch", pharm, {"dispenses": [disp]})
step(3, "صيدلي", "إعادة إرسال نفس العملية (نفس client_uuid)", d["results"][0]["status"]=="duplicate" and {b["id"]: b["quantity"] for b in lots_of(pharm)}==after, f"النتيجة: {d['results'][0]['status']}، المخزون لم يتغير")
left = sum(b["quantity"] - b.get("reserved_qty", 0) for b in usable(lots_of(pharm)))
over = {"client_uuid": str(uuid.uuid4()), "dispensed_at": "2026-12-21T08:05:00Z", "created_offline": True, "payment_method": "cash",
        "items": [{"medicine_id": med, "quantity": left + 5}]}
s, d = call("POST", "/pharmacy/dispenses/batch", pharm, {"dispenses": [over]}); r = d["results"][0]
neg = [b for b in lots_of(pharm) if b["quantity"] < 0]
c0 = r["conflicts"][0] if r["conflicts"] else {}
step(4, "صيدلي/مالك", f"صرف غير متصل {left+5} علبة والمتاح {left}", r["status"]=="created" and r["has_conflict"] and c0.get("fulfilled_qty")==left and not neg,
     f"قُبل البيع ({r['number']}) وسُجّل تعارض {c0.get('kind')} ({c0.get('fulfilled_qty')}/{c0.get('requested_qty')})، ولا كمية سالبة")
# 5 patient alert then receipt
import urllib.parse
s, al = call("POST", "/availability-alerts", patient, {"medicine_id": med})
s, av = call("GET", f"/medicines/{med}/availability")
body = json.dumps(av, ensure_ascii=False)
step(5, "مريض", "البحث عن الدواء بعد نفاده عند صيدلية أ", "quantity" not in body and "price" not in body, f"{len(av['data'])} صيدلية بمؤشر فقط؛ لا كميات ولا أسعار في الرد")
s, rc = call("POST", "/pharmacy/receipts", pharm, {"medicine_id": med, "batch_no": "E2E-1", "expiry_date": "2027-09-30", "quantity": 12,
        "purchase_price_minor": 900, "sale_price_minor": 1300, "client_uuid": str(uuid.uuid4())})
s, inbox = call("GET", "/me/notifications", patient)
s, al2 = call("GET", "/availability-alerts", patient)
mine = [x for x in al2["data"] if x["id"] == al["data"]["id"]][0]
step(6, "صيدلي/مريض", "استلام 12 علبة ثم إشعار المريض", rc.get("data",{}).get("quantity")==12 and len(inbox["data"])>=1 and mine["active"] is False,
     f"دفعة E2E-1، وصل إشعار للمريض ({len(inbox['data'])})، والتنبيه أُغلق")
# 7 exchange cycle owner A -> owner B
s, lots = call("GET", "/pharmacy/batches", owner, q="?in_stock=1")
cand = sorted([b for b in lots["data"] if b.get("days_to_expiry",0) >= 60 and b["quantity"]-b.get("reserved_qty",0) >= 10], key=lambda b: b["id"])[0]
s, off = call("POST", "/exchange/offers", owner, {"batch_id": cand["id"], "quantity": 6, "price_minor": 500, "reason": "surplus"})
s, req = call("POST", f"/exchange/offers/{off['data']['id']}/requests", ownerB, {"quantity": 4})
t = req["data"]["id"]
s1,_ = call("POST", f"/transfers/{t}/accept", owner); s2,_ = call("POST", f"/transfers/{t}/ship", owner); s3, recv = call("POST", f"/transfers/{t}/receive", ownerB)
s, lotsB = call("GET", "/pharmacy/batches", ownerB, q=f"?medicine_id={cand['medicine_id']}")
nb = [b for b in lotsB["data"] if b["batch_no"]==cand["batch_no"]]
step(7, "مالكا صيدليتين", "دورة تبادل كاملة 4 علب", (s1,s2,s3)==(200,200,200) and nb and nb[0]["expiry_date"]==cand["expiry_date"],
     f"قبول/شحن/استلام 200؛ دفعة جديدة عند ب برقم {cand['batch_no']} وانتهاء {cand['expiry_date']}")
s, x = call("POST", f"/transfers/{t}/receive", ownerB)
step(8, "مالك ب", "استلام نفس التحويل مرة ثانية", s==422, f"رُفض ({s})")
# 9 isolation
s, other = call("GET", f"/pharmacy/dispenses/{r['id']}", ownerB)
step(9, "مالك ب", "فتح عملية صرف لصيدلية أ", s in (403,404), f"الرد {s}")
json.dump(rows, open("e2e-rows.json","w"), ensure_ascii=False, indent=1)
