/* SecureSpace / AURORA MOTION. Presentation and friendly registration feedback only.
   The server remains authoritative for validation and authentication. */
(() => {
  'use strict';
  const launch = () => {
    const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const fine = matchMedia('(pointer: fine)').matches;
    const scene = document.querySelector('.ss-kinetic');
    const canvas = scene?.querySelector('canvas');
    if (!scene || !canvas) return;

    // Draw a living constellation at a modest capped rate, skipping invisible tabs.
    if (!reduced) {
      const context = canvas.getContext('2d', { alpha: true });
      if (context) {
        let w=0,h=0,dpr=1,particles=[],raf=0,last=0,active=true;
        const random=(min,max)=>Math.random()*(max-min)+min;
        const resize=()=>{
          const oldW=w,oldH=h;
          w=window.innerWidth;h=window.innerHeight;
          dpr=Math.min(devicePixelRatio||1,1.6);
          canvas.width=Math.round(w*dpr);canvas.height=Math.round(h*dpr);
          context.setTransform(dpr,0,0,dpr,0,0);
          const count=w<600?22:w<1100?36:57;
          particles=Array.from({length:count},(_,i)=>{
            const old=particles[i];
            return {x:old?old.x*w/Math.max(oldW,1):random(0,w),y:old?old.y*h/Math.max(oldH,1):random(0,h),
              vx:random(-.18,.18),vy:random(-.16,.16),size:random(.85,2.4),phase:random(0,7),color:i%3};
          });
        };
        resize();
        window.addEventListener('resize',resize,{passive:true});
        let pointerX=-500,pointerY=-500;
        if (fine) window.addEventListener('pointermove',e=>{pointerX=e.clientX;pointerY=e.clientY;},{passive:true});
        const frame=(now)=>{
          raf=requestAnimationFrame(frame);
          if (!active || now-last<27) return;
          const step=Math.min(2.3,(now-last)/32||1);last=now;
          context.clearRect(0,0,w,h);
          const connectDist=w<600?110:165;
          for (const p of particles){
            p.x+=p.vx*step;p.y+=p.vy*step;
            if (p.x<-15)p.x=w+15;if(p.x>w+15)p.x=-15;
            if (p.y<-15)p.y=h+15;if(p.y>h+15)p.y=-15;
            const pulse=.55+.45*Math.sin(now*.0014+p.phase);
            context.beginPath();context.arc(p.x,p.y,p.size*(.85+pulse*.35),0,Math.PI*2);
            context.fillStyle=p.color===0?`rgba(176,158,255,${.36+pulse*.55})`:p.color===1?`rgba(91,235,244,${.33+pulse*.45})`:`rgba(245,244,255,${.3+pulse*.45})`;
            context.fill();
            if (Math.abs(p.x-pointerX)<100&&Math.abs(p.y-pointerY)<100) {
              context.beginPath();context.arc(p.x,p.y,p.size*2.4,0,2*Math.PI);
              context.strokeStyle='rgba(117,226,244,.18)';context.lineWidth=.7;context.stroke();
            }
          }
          for (let i=0;i<particles.length;i++)for(let j=i+1;j<particles.length;j++){
            const a=particles[i],b=particles[j];
            const dx=a.x-b.x,dy=a.y-b.y,dist2=dx*dx+dy*dy;
            if(dist2>connectDist*connectDist)continue;
            const opacity=.19*(1-Math.sqrt(dist2)/connectDist);
            context.beginPath();context.moveTo(a.x,a.y);context.lineTo(b.x,b.y);
            context.strokeStyle=`rgba(123,191,250,${opacity})`;context.lineWidth=.75;context.stroke();
          }
        };
        document.addEventListener('visibilitychange',()=>{active=!document.hidden;if(active)last=performance.now();});
        raf=requestAnimationFrame(frame);
        window.addEventListener('pagehide',()=>cancelAnimationFrame(raf),{once:true});
      }
    }

    // Moving reflections respond to pointer position without introducing layout shifts.
    if (!reduced && fine) {
      const focusPanels=[...document.querySelectorAll('.register-panel,.register-recovery')];
      focusPanels.forEach(panel=>{
        const scan=document.createElement('span');scan.className='ss-panel-scan';scan.setAttribute('aria-hidden','true');panel.prepend(scan);
        let raf=0;
        panel.addEventListener('pointermove',event=>{
          if(raf)return;
          raf=requestAnimationFrame(()=>{
            const r=panel.getBoundingClientRect();
            const x=(event.clientX-r.left)/r.width-.5,y=(event.clientY-r.top)/r.height-.5;
            panel.style.transform=`perspective(1100px) rotateX(${(-y*3.8).toFixed(2)}deg) rotateY(${(x*4).toFixed(2)}deg) translateY(-2px)`;
            raf=0;
          });
        },{passive:true});
        panel.addEventListener('pointerleave',()=>{if(raf)cancelAnimationFrame(raf);raf=0;panel.style.transform='';});
      });
      // All form controls remain fully clickable; card tilt is for presentation only.
    }

    // Refresh the CAPTCHA picture without clearing all entered registration details.
    document.querySelectorAll('[data-refresh-captcha]').forEach(link=>{
      link.addEventListener('click',event=>{
        const holder=link.closest('.field');
        const picture=holder?.querySelector('img');
        if(!picture)return;
        event.preventDefault();
        const url=new URL(picture.src,location.href);
        url.searchParams.set('fresh',String(Date.now()));
        picture.src=url.toString();
        const input=holder.querySelector('input[name="captcha"]');
        if(input)input.value='';
        link.textContent='New code requested';
        picture.addEventListener('load',()=>{link.textContent='Refresh CAPTCHA';},{once:true});
      });
    });
    const register=document.querySelector('[data-registration-page]');
    if(!register)return;
    const form=register.querySelector('form');
    const status=register.querySelector('.register-live-status');
    if(!form)return;
    const field=id=>document.getElementById(id);
    const errMsg=(input,msg)=>{
      const err=field('error-'+input.id);
      if(err && input.id!=='username')err.textContent=msg||'';
      input.setAttribute('aria-invalid',msg?'true':'false');
      input.closest('.field')?.classList.toggle('is-valid',!msg&&!!input.value.trim()&&!['password','confirm_password'].includes(input.name));
      return !msg;
    };
    const phoneGood=number=>{
      const dig=number.replace(/\D/g,'');
      return /^(09\d{9}|639\d{9}|9\d{9})$/.test(dig)&&/^[\d+\s().-]+$/.test(number);
    };
    const checks={
      id_number:v=>'', // Optional: store an ID when it fits the database.
      first_name:v=>v.length>=1&&v.length<=26?'':'Enter your first name (up to 26 characters).',
      family_name:v=>v.length>=1&&v.length<=26?'':'Enter your family name (up to 26 characters).',
      middle_name:v=>v.length<=26?'':'Use at most 26 characters.',
      birthdate:v=>!v||(!Number.isNaN(new Date(v+'T00:00:00').getTime())&&new Date(v+'T00:00:00')<=new Date())?'':'Choose a past birthdate, or leave it blank.',
      street:v=>'',barangay:v=>'',city:v=>'',province:v=>'',country:v=>'',zip:v=>'',
      email:v=>/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)?'':'Enter a valid email address.',
      mobile:v=>'', // Any phone format is optional; invalid numbers are ignored.
      primary_purpose:v=>'',
      username:v=>/^[A-Za-z0-9._-]{3,32}$/.test(v)?'':'Choose 3–32 letters, digits, dots, dashes or underscores.'
    };
    const validation=(input)=>{
      const check=checks[input.name];if(!check)return true;
      const v=input.value.trim().replace(/\s+/g,' ');
      // An empty required field is already explained by native form validation.
      return errMsg(input,v||!input.required?check(v):'Required field.');
    };
    Object.keys(checks).forEach(name=>{
      const input=form.elements.namedItem(name);
      if(!input||!input.addEventListener)return;
      input.addEventListener('blur',()=>validation(input));
      input.addEventListener('input',()=>{
        if(input.getAttribute('aria-invalid')==='true')validation(input);
        else input.closest('.field')?.classList.toggle('is-valid',input.value.trim().length>0);
      });
    });
    const submit=(event)=>{
      let first=null;
      for(const name of Object.keys(checks)){
        const input=form.elements.namedItem(name);
        if(input&&!validation(input)&&!first)first=input;
      }
      const p=field('register-password'),c=field('register-confirm');
      if(p&&(p.value.length<8||p.value.length>72)){
        errMsg(p,'Use at least 8 characters (up to 72).');first||=p;
      }else if(p)errMsg(p,'');
      if(p&&c&&p.value!==c.value){errMsg(c,'Passwords do not match.');first||=c;}else if(c)errMsg(c,'');
      // Avoid preventDefault for browser-native required fields not handled above.
      if(first){
        event.preventDefault();event.stopImmediatePropagation();
        if(status){status.hidden=false;status.textContent='Please correct the highlighted field before creating your account. Your progress is safe.';}
        first.focus({preventScroll:true});first.scrollIntoView({behavior:reduced?'instant':'smooth',block:'center'});
      }
    };
    // Capture-phase runs before legacy form animation listeners, without changing POST.
    form.addEventListener('submit',submit,{capture:true});
    const invalid=register.dataset.invalidField;
    if(invalid){
      const target=field(invalid);
      if(target){
        target.setAttribute('aria-invalid','true');
        register.querySelector('[data-jump-to-error]')?.addEventListener('click',()=>{target.scrollIntoView({behavior:reduced?'instant':'smooth',block:'center'});target.focus({preventScroll:true});});
      }
    }
    const birthday=field('birthdate');if(birthday?.value)birthday.dispatchEvent(new Event('change'));
  };
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',launch,{once:true});else launch();
})();
