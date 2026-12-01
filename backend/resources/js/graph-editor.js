const root = document.querySelector('#graph-editor');
if (root) init(root);

function init(root) {
    const get = s => root.querySelector(s);
    const form = get('form'), field = n => form.elements.namedItem(n);
    const svg = get('svg'), viewport = svg.parentElement, box = svg.viewBox.baseVal;
    const {nodes,edges} = JSON.parse(get('[data-graph]').textContent);
    const picker=get('[data-select]'), feedback=get('[data-feedback]');
    const code=id=>nodes.find(n=>String(n.id)===String(id))?.code || '…';
    const objects=new Map();
    for(const [kind,rows] of [['node',nodes],['edge',edges]]) for(const row of rows){
        const key=kind+':'+row.id;
        objects.set(key,{kind,row});
        picker.add(new Option(kind==='node'?row.code:code(row.source_node_id)+(row.is_bidirectional?' ↔ ':' → ')+code(row.target_node_id)+' · '+row.distance_meters+' m',key));
    }
    let kind,row,pan=true,zoom=1,baseline,dirty=false,busy=false,stale=false,gesture;
    const snapshot=()=>JSON.stringify([...new FormData(form)]);
    const discard=()=>!dirty || confirm('Buang perubahan lokal pada objek ini?');
    function controls(){
        get('[data-pan]').setAttribute('aria-pressed',String(pan));
        for(const b of root.querySelectorAll('[data-mode]')) b.setAttribute('aria-pressed',String(!pan && !row && kind===b.dataset.mode));
        svg.style.touchAction=pan?'pan-x pan-y':'none';
        svg.style.cursor=pan?'grab':'crosshair';
        get('[data-context]').textContent=(pan?'Geser denah · ':'')+(row?'Edit ':'Tambah ')+(kind==='node'?'titik':'koneksi');
    }
    function syncRoom(){
        field('room_id').disabled=field('node_type').value!=='room';
        if(field('room_id').disabled) field('room_id').value='';
    }
    function select(type,object=null){
        form.reset(); kind=type; row=object;
        picker.value=row?kind+':'+row.id:'';
        field('kind').value=kind;field('id').value=row?.id??'';
        for(const group of form.querySelectorAll('fieldset')){
            group.disabled=group.dataset.fields!==kind;
            group.style.display=group.disabled?'none':'';
            if(!group.disabled && row) for(const f of group.elements){
                const value=row[f.name]; f.value=typeof value==='boolean'?Number(value):value??'';
            }
        }
        syncRoom();baseline=snapshot();controls();refresh();
    }
    function edgeError(){
        if(kind!=='edge')return '';
        const a=field('source_node_id').value,b=field('target_node_id').value;
        if(!a||!b)return '';
        if(a===b)return 'Pilih dua titik berbeda.';
        const duplicate=edges.some(e=>e.id!==row?.id && e.connection_type===field('connection_type').value &&
            ((String(e.source_node_id)===a && String(e.target_node_id)===b) ||
            (String(e.source_node_id)===b && String(e.target_node_id)===a && (e.is_bidirectional||field('is_bidirectional').value==='1'))));
        return duplicate?'Koneksi dengan jenis dan arah ini sudah tersedia.':'';
    }
    function refresh(){
        dirty=snapshot()!==baseline;
        const error=edgeError();
        feedback.textContent=stale?'Graf berubah. Salin perubahan lokal lalu muat ulang halaman.':error || (dirty?'Ada perubahan lokal yang belum disimpan.':'Tidak ada perubahan lokal.');
        get('[data-save]').disabled=!dirty||stale||!!error;
        get('[data-reset]').disabled=!dirty;
        draw();
    }
    function shape(layer,tag,attrs,key){
        const el=document.createElementNS(svg.namespaceURI,tag);
        for(const [k,v] of Object.entries(attrs))el.setAttribute(k,v);
        el.dataset.key=key;layer.append(el);return el;
    }
    function draw(){
        const dots=get('[data-nodes]'),lines=get('[data-edges]');
        dots.replaceChildren();lines.replaceChildren();
        const unit=box.width/(svg.getBoundingClientRect().width||500);
        const pts=new Map(nodes.map(n=>[String(n.id),[n.x_normalized*box.width,n.y_normalized*box.height]]));
        const id=String(row?.id??'new'), x=field('x_normalized'),y=field('y_normalized');
        if(kind==='node' && x.value && y.value && x.validity.valid && y.validity.valid)pts.set(id,[x.valueAsNumber*box.width,y.valueAsNumber*box.height]);
        const a=field('source_node_id').value,b=field('target_node_id').value;
        const connections=edges.filter(e=>kind!=='edge'||e.id!==row?.id);
        if(kind==='edge')connections.push({id,source_node_id:a,target_node_id:b,is_bidirectional:field('is_bidirectional').value==='1',selected:true});
        for(const e of connections){
            const from=pts.get(String(e.source_node_id)),to=pts.get(String(e.target_node_id));
            if(!from||!to)continue;
            const [x1,y1]=from,[x2,y2]=to;
            const key='edge:'+e.id,stroke=e.selected?'#a34400':'#4536a4';
            shape(lines,'line',{x1,y1,x2,y2,stroke,'stroke-width':4,'vector-effect':'non-scaling-stroke'},key);
            const dx=x2-x1,dy=y2-y1,length=Math.hypot(dx,dy);
            if(length>unit*12){
                for(const sign of e.is_bidirectional?[1,-1]:[1]){
                    const t=sign===1?.65:.35,px=x1+dx*t,py=y1+dy*t,u=dx/length*unit*sign,v=dy/length*unit*sign;
                    shape(lines,'polygon',{points:[[px+6*u,py+6*v],[px-4*u-4*v,py-4*v+4*u],[px-4*u+4*v,py-4*v-4*u]].map(p=>p.join(',')).join(' '),fill:stroke},key);
                }
            }
        }
        for(const [key,[cx,cy]] of pts){
            const active=kind==='node'?key===id:key===a||key===b;
            shape(dots,'circle',{cx,cy,r:(active?9:7)*unit,fill:active?'#a34400':'#4338ca',stroke:'white','stroke-width':2,'vector-effect':'non-scaling-stroke'},'node:'+key);
        }
        get('[data-connection]').textContent=kind==='edge'?('Asal '+code(a)+' · Tujuan '+code(b)+' · '+({'0':'Satu arah','1':'Dua arah'}[field('is_bidirectional').value]??'Pilih arah')+' · '+(field('distance_meters').value||'…')+' m'):'';
    }
    const point=e=>new DOMPoint(e.clientX,e.clientY).matrixTransform(svg.getScreenCTM().inverse());
    function place(x,y){
        const norm=(v,size)=>Math.max(0,Math.min(1,v/size)).toFixed(6);
        field('x_normalized').value=norm(x,box.width);field('y_normalized').value=norm(y,box.height);refresh();
    }
    svg.onpointerdown=e=>{
        if(busy||!e.isPrimary||e.button!==0||(pan&&e.pointerType!=='mouse'))return;
        const key=e.target.dataset.key,obj=objects.get(key);
        if(!pan && kind==='edge' && !row && obj?.kind==='node'){
            const first=field('source_node_id'),last=field('target_node_id');
            if(first.value && last.value){feedback.textContent='Ubah asal atau tujuan pada panel properti.';return;}
            if(first.value===String(obj.row.id)){feedback.textContent='Pilih titik tujuan berbeda.';return;}
            (first.value?last:first).value=obj.row.id;refresh();return;
        }
        if(!pan && obj && obj.row!==row){if(!discard())return;select(obj.kind,obj.row);}
        gesture={id:e.pointerId,start:point(e),sx:e.clientX,sy:e.clientY,left:viewport.scrollLeft,top:viewport.scrollTop,
            node:key?.startsWith('node:'),empty:!key,x:field('x_normalized').valueAsNumber*box.width,y:field('y_normalized').valueAsNumber*box.height};
        svg.setPointerCapture(e.pointerId);
    };
    svg.onpointermove=e=>{
        if(gesture?.id!==e.pointerId)return;
        const dx=e.clientX-gesture.sx,dy=e.clientY-gesture.sy;
        if(!gesture.moved && Math.hypot(dx,dy)<4)return;
        gesture.moved=true;
        if(pan){viewport.scrollTo(gesture.left-dx,gesture.top-dy);return;}
        if(kind==='node'&&gesture.node){const p=point(e);place(gesture.x+p.x-gesture.start.x,gesture.y+p.y-gesture.start.y);}
    };
    svg.onpointerup=e=>{
        if(gesture?.id===e.pointerId && !pan && !row && kind==='node' && gesture.empty && !gesture.moved){const p=point(e);place(p.x,p.y);}
        gesture=null;
    };
    svg.onpointercancel=svg.onlostpointercapture=()=>{gesture=null;};
    get('[data-pan]').onclick=()=>{pan=true;controls();};
    for(const b of root.querySelectorAll('[data-mode]')) b.onclick=()=>{if(discard()){pan=false;select(b.dataset.mode);}};
    for(const b of root.querySelectorAll('[data-zoom]')) b.onclick=()=>{zoom=Math.max(1,Math.min(4,zoom*Number(b.dataset.zoom)));svg.style.width=zoom*100+'%';draw();};
    picker.onchange=()=>{if(discard()){const obj=objects.get(picker.value);pan=false;select(obj?.kind??'node',obj?.row);}else picker.value=row?kind+':'+row.id:'';};
    get('[data-reset]').onclick=()=>{if(discard())select(kind,row);};
    form.oninput=e=>{if(e.target!==picker){syncRoom();refresh();}};
    window.addEventListener('beforeunload',e=>{if(dirty){e.preventDefault();e.returnValue='';}});
    form.onsubmit=async e=>{
        e.preventDefault();if(!dirty||stale||busy||edgeError())return;
        busy=true;root.inert=true;
        try{
            const res=await fetch(form.action,{method:'POST',headers:{Accept:'application/json'},body:new FormData(form)});
            if(res.status===409){stale=true;refresh();return;}
            const json=await res.json();
            if(!res.ok||!json.message)throw Error(Object.values(json.errors??{}).flat().join(' ')||'Penyimpanan gagal. Periksa isian dan sesi admin.');
            dirty=false;location.reload();
        }catch(err){feedback.textContent=err instanceof SyntaxError||err instanceof TypeError?'Hasil penyimpanan belum terkonfirmasi. Perubahan lokal masih tersedia.':err.message;}
        finally{busy=false;root.inert=false;}
    };
    select('node');new ResizeObserver(draw).observe(viewport);
}
