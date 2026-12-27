import sys,json,re,collections,itertools
from fractions import Fraction
from datetime import date
D=json.load(sys.stdin)
def doc(k):
    return D[k]['text']
t=doc('D09')
js=doc('D07')
ru=json.loads(doc('D08').split('\n',1)[1])
card=ru['exchangers_card']['card']
sig=ru['exchange_table']['signals']
parts=re.split(r'(?m)^\[([A-Z_0-9]+)\]\s*$',t)
sec={parts[i]:parts[i+1].strip('\n') for i in range(1,len(parts),2)}
vocab={}
for line in sec['VOCAB'].splitlines():
    if line.strip():
        k,v=line.split('=',1)
        vocab[k]=v
def decode(x):
    if re.fullmatch(r'@\d+',x):
        return vocab[x]
    return x if x!='' else None
def table(name):
    lines=[s for s in sec[name].splitlines() if s.strip()]
    head=lines[0].split('|')
    out=[]
    for i,line in enumerate(lines[1:],1):
        vals=line.split('|')
        if len(vals)!=len(head):
            raise ValueError((name,i,len(head),len(vals)))
        out.append(dict(zip(head,map(decode,vals))))
    return out
base=table('EXCHANGERS_74')
events=table('SCORE_CHANGES_71')
diffs=table('CROSS_SNAPSHOT_DIFFS_80')
latest={r['slug']:r for r in base}
assert len(latest)==len(base)
checks={}
def check(name,key,actual,expected):
    z=checks.setdefault(name,{'n':0,'match':0,'mismatch':0,'examples':[]})
    z['n']+=1
    if actual==expected:
        z['match']+=1
    else:
        z['mismatch']+=1
        if len(z['examples'])<5:
            z['examples'].append([key,str(actual)[:170],str(expected)[:170]])
def integer(x):
    return None if x is None else int(x)
def val(x):
    if x is None:return None
    return x.split('@',1)[0].lower()
def yes(x):return val(x) in ('1','true')
def conf(x):
    if x is None:return None
    return float(x.split('@',1)[1]) if '@' in x else 1.0
def compact(x):return ' '.join((x or '').split())
def asjson(x):return json.loads(x) if x else None
snapids=re.findall(r'(\d+):([\w-]+)\(([^,]+),complete,(\d+),err=0\)',t.split('[VOCAB]')[0])
ns=len(snapids)
assert ns==9
snap=[{k:v.copy() for k,v in latest.items()} for _ in range(ns)]
fields_diff=collections.Counter()
by_snap=collections.Counter()
seen=set()
for row in diffs:
    i=int(row['snap']);k=row['slug'];by_snap[i]+=1
    if (i,k) in seen:raise ValueError('duplicate diff')
    seen.add((i,k))
    for frag in row['changes_vs_latest'].split('; '):
        field,pair=frag.split('=',1)
        before,after=pair.split('->',1)
        before=decode(before);after=decode(after)
        if field not in latest[k]:raise KeyError(field)
        check('diff_target',str(i)+'/'+k+'/'+field,latest[k][field],after)
        snap[i][k][field]=before
        fields_diff[field]+=1
W={'A':1,'B':2,'C':3,'E':4,'F':3}
O={'manual_review':4,'freeze':-14,None:0}
R={'described':8,'unclear':0,'denied':0,None:0}
K={'optional':2,'depends_on_amount':2,'required':-2,None:0}
P={0:0,1:-6,2:-10}
def state(r):
    return {'o':r['c.aml_outcome'],'r':r['c.aml_recover_path'],'k':r['c.kyc_mode'],'u':yes(r['c.kyc_refund_aml_no_kyc']),'firm':{a for a in 'ABCDEF' if r['p.sc.'+a]=='firm'},'d':integer(r['c.open_disputes_count'])}
def score(s):
    if 'D' in s['firm']:return None
    if s['o'] not in O or s['r'] not in R or s['k'] not in K or s['d'] not in P:return None
    return 50+O[s['o']]+R[s['r']]+K[s['k']]+4*int(s['u'])+sum(W[a] for a in s['firm'])+P[s['d']]
def tier(n):
    if n is None or n==0 or n>=85:return None
    return 'high' if n>=70 else 'moderate' if n>=35 else 'risk'
def verdict(n):
    if n is None:return None
    return 'Максимальный уровень доверия' if n>=85 else 'Высокий уровень доверия' if n>=70 else 'Умеренный уровень доверия' if n>=35 else 'Низкий уровень доверия' if n>0 else 'Недостаточно данных'
def counts(r,adjust=True):
    y=lambda a:int(yes(r['s.'+a]))
    refunds=sum(r['p.sc.'+a]=='firm' for a in 'ABCDEF')
    ka=sum(y('aml.aml_outcome_'+a) for a in ('freeze','manual_review','refund','unclear'))+y('kyc.kyc_not_required')+y('kyc.kyc_outcome_described')
    reviews=y('reviews.min_reviews_100')+y('reviews.no_negative_7d')+y('reviews_disputes.no_negative_30d')+y('reviews_disputes.no_disputes')*int(not adjust or r['p.disputes_state']!='untracked')
    service=y('quality.no_delay_complaints')+y('quality.no_support_silence')
    return (refunds,ka,reviews,service)
def count_text(x):return ','.join(str(a)+'/'+str(b) for a,b in zip(x,(6,6,4,2)))
score_sums=[];tier_hist=[];avail=[];unknown_scores=[];counter_sums=[]
mirror=[('p.ri.aml_outcome','c.aml_outcome'),('p.ri.aml_recover_path','c.aml_recover_path'),('p.ki.mode','c.kyc_mode'),('p.ki.required_always','c.kyc_required_always'),('p.ki.freeze_on_refusal','c.kyc_freeze_on_refusal'),('p.ki.regulator_on_refusal','c.kyc_regulator_on_refusal'),('p.ki.refund_aml_no_kyc','c.kyc_refund_aml_no_kyc'),('p.ki.refund_standard_no_kyc','c.kyc_refund_standard_no_kyc'),('p.ri.coverage_score','c.refund_coverage_score'),('p.ri.has_aml','c.refund_has_aml'),('p.open_disputes','c.open_disputes_count')]
for i,ss in enumerate(snap):
    scores=[];th=collections.Counter();tot=[0]*4
    for k,r in ss.items():
        key=str(i)+'/'+k;s=state(r);n=score(s);actual=integer(r['p.trust_score'])
        if any(r['p.sc.'+a] not in ('firm','not_covered','discretion') for a in 'ABCDEF'):n=None
        if n is None:unknown_scores.append(key)
        check('score_profile',key,n,actual)
        check('score_canonical',key,n,integer(r['c.trust_score']))
        check('score_bounds',key,actual is None or 0<=actual<=100,True)
        if tier(actual) is not None:check('tier_observed',key,tier(actual),r['p.trust_tier'])
        scores.append(actual or 0);th[r['p.trust_tier']]+=1
        for a,b in mirror:check('mirror_'+a,key,r[a],r[b])
        c=counts(r)
        for j,x in enumerate(c):tot[j]+=x
        for a in ('p.refund.score','p.ri.coverage_score','c.refund_coverage_score'):check('coverage_'+a,key,c[0],integer(r[a]))
    score_sums.append(sum(scores));tier_hist.append(dict(th));avail.append(sum(yes(r['p.available']) for r in ss.values()));counter_sums.append(tot)
style_line=next(x for x in t.splitlines() if x.startswith('style_legend='))
styles={}
for part in style_line[len('style_legend='):].split('; '):
    if '=' in part:
        code,css=part.split('=',1);styles[code]=css.rstrip(';')
style_expected={'S0':'color:#ff652b','S1':'border-color:rgba(0,0,0,0.04);background-color:#f7f8fa;color:rgba(0,0,0,0.5)','S2':'color:#00b774','S3':'border-color:rgba(255,101,43,0.1);background-color:rgba(255,101,43,0.06);color:#ff652b','S4':'border-color:rgba(0,183,116,0.1);background-color:rgba(0,183,116,0.06);color:#00b774'}
for k,v in style_expected.items():check('style_legend',k,styles.get(k),v)
def plural_index(n):
    return 2 if 11<=n%100<=14 else 0 if n%10==1 else 1 if 2<=n%10<=4 else 2
def plural(text,n):
    a=[x.strip() for x in text.split('|')]
    return a[plural_index(n) if len(a)>1 else 0].replace('{count}',str(n))
def num(x):return str(x).replace('.',',')
def term(z):
    n=z['max'];mi=z.get('min');u=z['unit']
    forms={'hours':['час','часа','часов'],'days':['день','дня','дней'],'business_days':['рабочий день','рабочих дня','рабочих дней'],'months':['месяц','месяца','месяцев']}
    ix=plural_index(int(n)) if int(n)==n else 1
    return 'за '+((num(mi)+'–') if mi is not None and mi!=n else '')+num(n)+' '+forms[u][ix]
def chips(r):
    n=max(0,min(6,integer(r['p.ri.coverage_score']) or 0));code=r['p.ac.code'] or 'not_described'
    left=sig['chips']['refundCoverage'].replace('{n}',str(n))+' [S1]'
    right=sig['ts3']['chips'][code];z=asjson(r['p.ac.chip_term'])
    if z and z.get('firm') is True and code in ('refund_no_docs','refund_after_docs'):right+=' '+term(z)
    c={'no_refund':'S3','refund_no_docs':'S4'}.get(code,'S1')
    return left+'; '+right+' ['+c+']'
def dispute(r,catalog=False):
    st=r['p.disputes_state'];n=integer(r['p.open_disputes']) or 0
    if st=='untracked':return card['disputesNotTracked'],False
    if st=='stale':return (card['disputesNoData'],False) if n==0 else (plural(card['openDisputes'],n)+' · '+card['disputesOutdated'],True)
    if catalog and yes(r['p.no_disputes']):return card['noDisputes'],False
    if n>0:return plural(card['openDisputes'],n),True
    return (None,False) if catalog else (card['noDisputes'],False)
chip_hist=collections.Counter();aml_cross=collections.Counter();catalog_missing=collections.Counter();counter_hist=[collections.Counter() for _ in range(4)];review_equal=[];suffix_n=0;kyc_conflicts=[];dom_sums=[0]*4
for r in base:
    k=r['slug'];n=integer(r['p.trust_score']);cs=counts(r)
    actual=tuple(tuple(map(int,z.split('/'))) for z in r['dom.cnt'].split(','))
    for j,name in enumerate(('refund','kyc_aml','reviews','service')):
        check('counter_'+name,k,(cs[j],(6,6,4,2)[j]),actual[j]);counter_hist[j][actual[j][0]]+=1;dom_sums[j]+=actual[j][0]
    check('counter_all',k,count_text(cs),r['dom.cnt'])
    check('counter_reviews_raw',k,counts(r,False)[2],actual[2][0])
    check('header_number',k,r['dom.ht'],str(n) if n is not None else '—')
    check('header_color',k,r['dom.hs'],'S2' if (n or 0)>=70 else 'S0')
    check('verdict',k,r['dom.vd'],verdict(n))
    check('cta_number_compressed',k,r['dom.ct'] or r['dom.ht'],str(n) if n is not None else '—')
    expected=chips(r)
    check('policy_chips_full',k,compact(r['dom.ch']),compact(expected))
    observed=compact(r['dom.ch']).split('; ');wanted=compact(expected).split('; ')
    for j,name in enumerate(('refund','aml')):
        if j<len(observed):
            check('chip_text_'+name,k,observed[j].rsplit(' [',1)[0],wanted[j].rsplit(' [',1)[0]);check('chip_style_'+name,k,observed[j].rsplit(' [',1)[-1],wanted[j].rsplit(' [',1)[-1])
    code=r['p.ac.code'];chip_hist[code]+=1;aml_cross[(r['c.aml_outcome'],code)]+=1
    if ' за ' in expected:suffix_n+=1
    if yes(r['c.kyc_required_always']) and r['c.kyc_mode']!='required':kyc_conflicts.append(k)
    hm=compact(r['dom.hm']);cc=compact(r['cat.chips']);un=not yes(r['p.available'])
    check('header_unavailable',k,card['temporarilyUnavailable'] in hm,un)
    hd,_=dispute(r);check('header_dispute',k,hm.endswith(hd),True)
    mr=re.search(r'(\d+) (отзывов|отзыва|отзыв)(?: |$)',hm)
    check('header_reviews_present',k,bool(mr),True)
    if mr:
        rn=int(mr.group(1));check('header_reviews_plural',k,mr.group(0).strip(),plural(card['reviewsCount'],rn))
        if rn==integer(r['c.total_reviews_count']):review_equal.append(k)
    ca=[x.strip() for x in cc.split('; ') if x.strip()]
    desired=[]
    if un:desired.append(card['temporarilyUnavailable']+' [--unavailable]')
    noncity=[card['temporarilyUnavailable'],card['hasLicense'],card['noDisputes'],card['disputesNotTracked'],card['disputesNoData']]
    cities=[x for x in ca if x.endswith(' []') and not any(x.startswith(s) for s in noncity) and not re.match(r'^\d+ спор',x)]
    check('city_cardinality',k,len(cities)<=1,True)
    if cities:
        desired.extend(cities);m=re.search(r' \+(\d+) \[\]$',cities[0]);cn=1+(int(m.group(1)) if m else 0)
        check('city_cross_dom',k,plural(card['citiesCount'],cn) in hm,True)
    else:check('city_cross_dom',k,'Доступно в ' in hm,False)
    if yes(r['p.has_license']):desired.append(card['hasLicense']+' []')
    cd,warn=dispute(r,True)
    if cd:desired.append(cd+(' [--warning]' if warn else ' []'))
    check('catalog_chips',k,ca,desired)
    rows=compact(r['cat.rows']);rr=rows.split('; ') if rows else []
    trust=next((x for x in rr if x.startswith('Trust Score ')),None)
    if trust:
        check('catalog_trust',k,trust,'Trust Score '+str(n)+' [--'+(r['p.trust_tier'] or 'unknown')+' --trust]')
    else:catalog_missing['trust']+=1
    for field,label in [('refund',card['refund']),('kyc','KYC'),('aml',card['aml'])]:
        row=next((x for x in rr if x.startswith(label+' ')),None)
        if row:
            pre=''
            if field=='refund' and integer(r['p.refund.score'])>0:pre=card['refundScore'].replace('{n}',r['p.refund.score'])+' · '
            check('catalog_'+field+'_text',k,row.split(' [',1)[0],label+' '+pre+r['p.'+field+'.label'])
            suffix=row.rsplit(' [',1)[-1].rstrip(']')
            if suffix:check('catalog_'+field+'_tone',k,'--'+r['p.'+field+'.tone'] in suffix,True)
            else:catalog_missing[field+'_tone']+=1
        else:catalog_missing[field]+=1
    f=cs[0];sc=[r['p.sc.'+a] for a in 'ABCDEF']
    fl='Возврат описан' if f>=3 else 'Возврат описан частично' if f else 'Возврат на усмотрение сервиса' if 'discretion' in sc else 'Возврат не описан'
    check('profile_refund_label_model',k,r['p.refund.label'],fl)
    check('profile_refund_tone_model',k,r['p.refund.tone'],'positive' if f>=3 else 'neutral')
    check('profile_aml_label_model',k,(r['p.aml.label'],r['p.aml.tone']),('Могут заморозить средства','danger') if r['c.aml_outcome']=='freeze' else ('На усмотрение сервиса','neutral'))
    kl=None
    if r['p.ki.refund_standard_no_kyc']=='0':kl=('Возврат только после KYC','danger')
    elif yes(r['p.ki.required_always']) or r['p.ki.mode']=='required':kl=('KYC обязателен','warning')
    elif yes(r['p.ki.freeze_on_refusal']):kl=('Заморозка средств при отказе от KYC','warning')
    elif r['p.ki.mode']=='depends_on_amount':kl=('KYC при крупных суммах','neutral')
    elif r['p.ki.mode']=='optional':kl=('KYC по риску','neutral')
    if kl:check('profile_kyc_label_candidate',k,(r['p.kyc.label'],r['p.kyc.tone']),kl)
    for key,raw in [('reviews.no_negative_7d','negative_reviews_last_7d'),('reviews_disputes.no_negative_30d','negative_reviews_last_30d'),('quality.no_delay_complaints','delay_complaints_last_30d'),('quality.no_support_silence','support_silence_complaints_last_30d')]:
        value=r['c.'+raw];expected_value='unknown' if value is None else '1' if int(value)==0 else '0'
        check('derived_'+key,k,val(r['s.'+key]),expected_value)
    for key,b in [('reviews.min_reviews_100',int(r['c.total_reviews_count'])>=100),('reviews_disputes.no_disputes',int(r['c.open_disputes_count'])==0),('refund.refund_good_coverage',f>=3),('refund.refund_medium_coverage',1<=f<=2),('refund.refund_none',f==0),('refund.refund_has_aml',yes(r['c.refund_has_aml'])),('aml.aml_outcome_freeze',r['c.aml_outcome']=='freeze'),('aml.aml_outcome_manual_review',r['c.aml_outcome']=='manual_review'),('aml.aml_outcome_refund',r['c.aml_recover_path']=='described'),('kyc.kyc_not_required',not yes(r['c.kyc_required_always']) and r['c.kyc_mode']!='required'),('kyc.kyc_outcome_described',yes(r['c.kyc_freeze_on_refusal'])),('licenses.has_license',r['c.license_status']=='licensed')]:
        check('derived_'+key,k,yes(r['s.'+key]),b)
    for x in ('eta_p50_minutes','avg_execution_minutes'):
        if r['c.'+x] is not None:check('execution_under30_'+x,k,yes(r['s.performance.execution_under_30min']),float(r['c.'+x])<30)
meta=next(x for x in t.splitlines() if x.startswith('common_xts_meta_all_74='))
check('xts_version_aggregate','all_74','v1.1' in meta and 'methodologyVersion:{default:"v1.1"}' in js,True)
faq1=next(x for x in t.splitlines() if x.startswith('faq_trust_sample=')).split('=',1)[1]
faq={faq1.split(': ',1)[0]:faq1.split(': ',1)[1]}
faq.update(json.loads(next(x for x in t.splitlines() if x.startswith('faq_trust_anomalies=')).split('=',1)[1]))
for k,v in faq.items():
    r=latest[k];n=int(r['p.trust_score']);a,b,c,d=counts(r)
    level='уровень риска' if n<35 else 'умеренный уровень' if n<70 else 'высокий уровень' if n<85 else 'максимальный уровень'
    expected=f'TrustScore {n} из 100 (оценка надёжности Nadoswap по отзывам, возвратам, KYC/AML и спорам), {level}: возвраты {a} из 6, KYC / AML {b} из 6, отзывы {c} из 4, качество сервиса {d} из 2.'
    check('faq_available_text',k,compact(v),expected)
ordered=sorted(base,key=lambda r:int(r['cat_pos']))
check('catalog_positions','all',[int(r['cat_pos']) for r in ordered],list(range(1,len(base)+1)))
for i in range(1,len(ordered)):
    a,b=ordered[i-1:i+1]
    check('catalog_order',i,(int(a['p.available']),int(a['p.trust_score']))>=(int(b['p.available']),int(b['p.trust_score'])),True)
scenario_names={'неверная сумма или сеть':'A','задержка платежа':'B','сбой обменника':'C','изменение курса':'D','после AML-проверки':'E','отмена до обработки':'F'}
def parts_of(e):
    return (e['cause'] or '').split('; ') if e['cause'] else []
def annotation(p):
    m=re.search(r'\(([+−-]\d+)\)\s*$',p)
    return int(m.group(1).replace('−','-')) if m else None
def clean(p):return re.sub(r'\s*\([+−-]\d+\)\s*$','',p)
def change_part(p):
    x=clean(p)
    if 'BestChange' in x:
        if x.startswith('Открыто споров'):return ('d',2)
        return ('d',1 if x.startswith('Открыт спор') else -1)
    if x.startswith('Возврат обещан твёрдо') or x.startswith('Возврат больше не обещан твёрдо'):
        return ('firm',(1 if x.startswith('Возврат обещан') else -1,[scenario_names[a] for a in re.findall('«([^»]+)»',x)]))
    label,pair=x.split(': ',1);a,b=pair.split(' → ')
    typ,mp={'Исход AML':('o',{'заморозка':'freeze','решает сервис':'manual_review','не описан':None}),'Выход из AML-проверки':('r',{'описан':'described','не описан':'unclear'}),'KYC':('k',{'обязателен всем':'required','по риску или сумме':'optional','не описан':None}),'Возврат по AML без KYC':('u',{'да':True,'нет':False,'не описано':False})}[label]
    return (typ,(mp[a],mp[b]))
def reverse_part(s,p):
    kind,x=change_part(p)
    before=score(s);valid=True
    if kind=='d':s['d']-=x
    elif kind=='firm':
        sign,letters=x
        for a in letters:
            if (a in s['firm'])!=(sign>0):valid=False
            if sign>0:s['firm'].discard(a)
            else:s['firm'].add(a)
    else:
        old,new=x;actual=s[kind]
        if kind=='k' and actual=='depends_on_amount':actual='optional'
        if actual!=new:valid=False
        s[kind]=old
    after=score(s)
    return (None if before is None or after is None else before-after),valid
es=collections.defaultdict(list);stat=collections.Counter();per_snap=[0]*ns;versions=collections.Counter();uniq=set();event_notes=collections.Counter();event_report=[]
for j,e in enumerate(events):
    k=e['slug'];key=k+'/'+e['date']+'/'+str(j);date.fromisoformat(e['date']);es[k].append((j,e))
    evkey=tuple(e[a] for a in e if a!='snaps');uniq.add(evkey)
    versions[e['ver']]+=1;event_notes[e['note']]+=1
    idx=range(ns) if e['snaps']=='all_9' else map(int,e['snaps'].split(','))
    for i in idx:per_snap[i]+=1
    old=integer(e['old']);new=integer(e['new']);pieces=parts_of(e);ann=[annotation(p) for p in pieces];declared=sum(x for x in ann if x is not None)
    if old is None:stat['initial']+=1
    else:stat['numeric_pair']+=1
    if pieces:stat['cause_present']+=1
    if old is None and pieces:stat['initial_with_cause']+=1
    if old is None and not pieces:stat['initial_without_cause']+=1
    if any('BestChange' in p for p in pieces):stat['dispute_events']+=1
    if old is not None and pieces:check('event_delta_vs_cause',key,new-old,declared)
    if e['sig_chg']:
        sigs={x.split(':',1)[0]:x.split('->',1)[1] for x in e['sig_chg'].split(';')}
        stat['sig_chg_present']+=1
        if 'BestChange' in (e['cause'] or '') and sigs.get('no_disputes')=='true':stat['initial_dispute_flag_contradiction']+=1
    check('event_version',key,e['ver'],'v1.3')
    check('event_new_bounds',key,0<=new<=100,True)
for k,seq in es.items():
    s=state(latest[k]);seq=sorted(seq,key=lambda pair:(pair[1]['date'],pair[0]),reverse=True)
    for j,e in seq:
        key=k+'/'+e['date']+'/'+str(j);new=integer(e['new']);old=integer(e['old']);new_hat=score(s)
        check('history_replay_new',key,new_hat,new)
        if old is None:check('history_initial_new',key,new_hat,new)
        deltas=[]
        for p in reversed(parts_of(e)):
            delta,ok=reverse_part(s,p);deltas.append(delta)
            check('history_transition_state',key+' '+clean(p),ok,True)
            a=annotation(p)
            check('event_component_vs_weight',key+' '+clean(p),delta,a if a is not None else 0)
        old_hat=score(s);pred_delta=sum(deltas) if None not in deltas else None
        if old is not None:
            check('history_replay_old',key,old_hat,old)
            check('event_delta_vs_weights',key,pred_delta,new-old)
        event_report.append([j+1,k,e['date'],old,new,new_hat,old_hat if deltas else None,pred_delta if deltas else None])
# Independent exact linear identification on the observed design.
columns=['base','manual_review','freeze','described','denied','optional','depends_on_amount','required','aml_no_kyc','A','B','C','E','F','one_dispute','two_disputes','fee15']
def features(r):
    s=state(r)
    return [1,int(s['o']=='manual_review'),int(s['o']=='freeze'),int(s['r']=='described'),int(s['r']=='denied'),int(s['k']=='optional'),int(s['k']=='depends_on_amount'),int(s['k']=='required'),int(s['u'])]+[int(a in s['firm']) for a in 'ABCEF']+[int(s['d']==1),int(s['d']==2),int(r['p.ri.fee_max_pct']=='15')]
def solve(rows):
    a=[list(map(Fraction,r)) for r in rows];m=len(columns);i=0;piv=[]
    for j in range(m):
        q=next((z for z in range(i,len(a)) if a[z][j]),None)
        if q is None:continue
        a[i],a[q]=a[q],a[i];v=a[i][j];a[i]=[x/v for x in a[i]]
        for z in range(len(a)):
            if z!=i and a[z][j]:
                v=a[z][j];a[z]=[x-v*y for x,y in zip(a[z],a[i])]
        piv.append(j);i+=1
    free=[j for j in range(m) if j not in piv]
    fixed={columns[j]:str(a[z][-1]) for z,j in enumerate(piv) if not any(a[z][f] for f in free)}
    inconsistent=any(not any(row[:-1]) and row[-1] for row in a)
    return {'rank':len(piv),'columns':m,'free_basis':[columns[j] for j in free],'fixed':fixed,'inconsistent':inconsistent}
mat={tuple(features(r)+[int(r['p.trust_score'])]) for ss in snap for r in ss.values()}
raw_fit=solve(mat)
anchored=list(mat)
def anchor(name,v):
    row=[0]*len(columns);row[columns.index(name)]=1;anchored.append(row+[v])
for e in events:
    if e['slug']=='cryptoxchange' and e['old'] is None:anchor('base',int(e['new']))
    if e['slug']=='cryptoxchange' and e['old'] is not None:
        for p in parts_of(e):
            kind,arg=change_part(p)
            if kind in ('o','r','k','u'):
                anchor({'o':'manual_review','r':'described','k':'optional','u':'aml_no_kyc'}[kind],annotation(p))
fit=solve(anchored)
# A diagnostic of observational equivalence, independent of field semantics.
vec={a:tuple(int(yes(r[a])) for r in base) for a in base[0] if a.startswith('s.')}
aliases=collections.defaultdict(list)
for a,v in vec.items():aliases[v].append(a)
def subset_matches(fields,j,cap=8):
    target=[int(r['dom.cnt'].split(',')[j].split('/')[0]) for r in base];ans=[]
    for size in range(len(fields)+1):
        for sel in itertools.combinations(fields,size):
            if all(sum(vec[a][i] for a in sel)==x for i,x in enumerate(target)):
                ans.append(list(sel))
    return {'n':len(ans),'examples':ans[:cap]}
field_summary={}
for field in base[0]:
    if field.startswith(('p.','c.','s.')):
        vv=collections.Counter(r[field] for r in base)
        field_summary[field]={'distinct':len(vv),'null':vv[None],'diff_rows':fields_diff[field]}
        if field.startswith('s.'):
            field_summary[field].update({'true':sum(yes(r[field]) for r in base),'unknown':sum(val(r[field])=='unknown' for r in base),'low_confidence':sum(conf(r[field]) is not None and conf(r[field])<1 for r in base)})
report={'execution':'computed from stdin','documents':{k:v.get('file') for k,v in D.items()},'coverage':{'snapshot_count':ns,'latest_rows':len(base),'reconstructed':sum(map(len,snap)),'vocabulary':len(vocab),'route_signals_nonempty_reported':re.search(r'route_signals_nonempty=(\d+)',t).group(1),'snapshot_ids':[s[1] for s in snapids]},'cross_snapshot':{'section_rows':len(diffs),'section_suffix':80,'rows_by_snapshot':dict(by_snap),'changed_cells':sum(fields_diff.values()),'changes_by_field':dict(fields_diff),'available':avail},'score':{'sum_by_snapshot':score_sums,'sum_all':sum(score_sums),'tier_by_snapshot':tier_hist,'unknown':unknown_scores,'D_status':dict(collections.Counter(r['p.sc.D'] for r in base)),'fee_pct':sorted({float(r['p.ri.fee_max_pct']) for r in base if r['p.ri.fee_max_pct'] is not None})},'events':{'rows':len(events),'unique':len(uniq),'classes':dict(stat),'versions':dict(versions),'notes':dict(event_notes),'per_snapshot':per_snap,'occurrences':sum(per_snap)},'history_replay':{'columns':['event','slug','date','old','new','predicted_new','predicted_previous_if_cause','predicted_delta'],'rows':sorted(event_report)},'counters':{'dom_histograms':[dict(x) for x in counter_hist],'dom_numerator_sums':dom_sums,'reconstructed_sums_by_snapshot':counter_sums,'ssr_snapshots':1},'ssr':{'policy_codes':dict(chip_hist),'aml_cross':{'/'.join(k):v for k,v in aml_cross.items()},'firm_suffixes':suffix_n,'header_reviews_equal_canonical':review_equal,'kyc_conflicts':kyc_conflicts,'faq_individual_texts':len(faq),'faq_template_reported':re.search(r'faq_trust_template_matches=([^\n]+)',t).group(1)},'catalog':{'missing_by_component':dict(catalog_missing),'nonempty_rows':sum(bool(r['cat.rows']) for r in base),'chips_present':sum(bool(r['cat.chips']) for r in base),'trust_css':'class only','directions_ssr':0},'identifiability':{'snapshot_model':raw_fit,'with_history_anchors':fit,'identical_boolean_vectors':[x for x in aliases.values() if len(x)>1],'kyc_aml_subset':subset_matches([a for a in vec if a.startswith(('s.aml.','s.kyc.'))],1),'service_subset':subset_matches([a for a in vec if a.startswith('s.quality.')],3)},'field_tests':field_summary,'checks':checks,'limits':['No complete raw JSON/HTML or CSS','Historical states reconstructed conditionally','Missing old is not a verified delta','No server formula or complete fallback code','No direction DOM']}
out=json.dumps(report,ensure_ascii=False,separators=(',',':'))
if len(out.encode('utf-8'))>63000:
    report['history_replay']['rows']=[r for r in event_report if r[4]!=r[5] or r[3] is not None and r[3]!=r[6]]
    report['history_replay']['output_mode']='mismatches only'
    out=json.dumps(report,ensure_ascii=False,separators=(',',':'))
if len(out.encode('utf-8'))>63000:
    report['field_tests']={k:v for k,v in field_summary.items() if k.startswith('s.') or v['diff_rows']}
    for z in checks.values():z['examples']=z['examples'][:1]
    out=json.dumps(report,ensure_ascii=False,separators=(',',':'))
if len(out.encode('utf-8'))>63000:
    report['field_tests']={};report['history_replay']['rows']=[]
    for z in checks.values():z['examples']=[]
    out=json.dumps(report,ensure_ascii=False,separators=(',',':'))
print(out)
