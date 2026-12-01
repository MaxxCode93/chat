
/* ------------------------------------------------------------------------
   CyberOne — base pública del sitio.
   La define index.php; si no está definida (por ejemplo en una vista
   antigua), se cae a la ruta relativa de siempre.
   ------------------------------------------------------------------------ */
var XC = window.XC || { base: '', url: function (p) { return (this.base + '/' + String(p).replace(/^\/+/, '')); } };

/* ------------------------------------------------------------------------
   Resolución de endpoints.

   Lo normal es que mod_rewrite esté activo y /gateway sea una ruta limpia.
   Pero si Apache tiene AllowOverride None (o mod_rewrite apagado) el
   .htaccess se ignora y /gateway devuelve 404. En ese caso se reescribe la
   petición a index.php/gateway, que funciona sin reescritura porque
   DirectoryIndex entrega index.php y PATH_INFO trae la ruta.

   El modo elegido se recuerda durante toda la sesión de la página, así que
   el coste es un único 404 la primera vez.
   ------------------------------------------------------------------------ */
var XC_ROUTE_MODE = 'pretty';   /* 'pretty' | 'fallback' */

/* Token CSRF: lo inyecta la vista en window.XC.csrf. Si no está (por
   ejemplo una vista antigua sin actualizar), se devuelve cadena vacía y el
   servidor decide: sólo exige el token a las acciones que lo necesitan. */
function token_csrf() {
    return (window.XC && window.XC.csrf) ? window.XC.csrf : '';
}

function xc_endpoint(nombre) {
    if (XC_ROUTE_MODE === 'fallback') {
        return XC.url('index.php/' + String(nombre).replace(/^\/+/, ''));
    }
    return XC.url(nombre);
}

/*
 * CyberOne v4.1.1 Beta
 * Powered By CyberOne
 * Correo: ysuarezlora@gmail.com
 */

var cliente = {
    server      : 0,            /* ultima respuesta del server */
    time        : 0,            /* time de enviar */
    ttime       : 0,            /* time para promediar */
    out         : false,        /* esta enviando */
    error       : 0,            /* cantidad de errores */
    init        : 0,            /* inactividad en el chat */
    interval    : null,         /* para el interval */
    ping        : 5,            /* time para el ping */
    lag         : 0,            /* tiempo de llegada */
    endcheck: function() {
        /* clear interval del ping */
        clearInterval(this.interval);
    },
    startcheck: function() {
        /* self */
        var self = this;

        /* interval for ping */
        this.interval = setInterval(function() {
                
            /* aumentar time */
            self.time++;

            /* aumentar ttime */
            self.ttime++;

            /* aumentar inactividad */
            self.init++;

            $('.xpin').html(-self.ping+self.time);
            
            /* Con long-polling hay casi siempre una petición en vuelo: el
               servidor la devuelve en cuanto hay novedades o al agotar la
               espera, y el propio callback vuelve a llamar a send(). Enviar
               además por reloj duplicaba peticiones sin traer nada nuevo.
               El latido se mantiene para el caso de que la petición en vuelo
               se haya quedado colgada (red caída, proxy que no responde):
               sin esto, el cliente se quedaría esperando para siempre. */
            if (self.out == false) {
                if (self.time == self.ping || self.ttime == 15) {
                    cmd.send();
                }
            } else if (self.time > self.ping + 40) {
                /* Nada en vuelo ha vuelto en ~45 s: se da por perdida. */
                self.time = 0;
                self.out = false;
                cmd.send();
            }

            if (self.error>0) {
                
            }else{
               
            }

            /* retrasar ping */
            if (self.init>300) {
                self.ping = 16;
            }else if(self.init<300 && self.ping==16) {
                /* restablecer */
                self.ping = 5;
            }

            /* 2hrs de inactividad */
            if (self.init>3600 && prv==0) {
                self.init=0;
                cmd.add({
                    act:'bye',
                    motivo:3
                },1);         
            }

            checkactive();
        },1000);
    }
};

var cmd = {
        
    /* comandos a enviar */
    comando: [],

    /* numero de envio */
    mx: 0,

    /* hasta donde se ha enviado */
    cur: 0,

    /* igresar data */
    add: function(data, s) {
        /* add comando */
        this.comando['cm'+this.mx] = data;

        /* sumate */
        this.mx++;

        /* envio directo */
        if (s) return this.send();
        return false;
    },

    /* enviar */
    send: function() {
        if (cliente.out != false) return;
        var str = '';
        for (var i = this.cur; i < this.mx; ++i) {
            var w = this.comando['cm'+i];
            if (w != null) {
                var d = '';
                // Cada valor se codifica por separado: &, +, =, % o saltos
                // dentro de una contraseña/mensaje no son separadores.
                for (var k in w)
                d += ((d == '') ? '' : '&') + encodeURIComponent(k) + '=' + encodeURIComponent(w[k]);
                str += ((str == '') ? '' : '\r\n') + d;
            }
        }
        cliente.out = true;
        return this.proccess(str);
    },

    proccess: function(w) {
        var data=(w)?w:'';      
        /* Si no hay nada que enviar, se pide long-polling: el servidor
           mantiene la petición abierta hasta que haya novedades o agote la
           espera. Así se dejan de hacer peticiones que sólo reciben "nada". */
        return ajax.submit({sess:sess,svr:cliente.server,data:data,mx:this.mx,csrf:token_csrf(),lp:(data===''?1:0),codec:2});
    },

    refresh: function(w) {
        for (var t=0;t<w;t++) {
            delete(cmd.comando['cm'+t]);
            cmd.cur=t;
        }
    }
};

var ajax = {
    exe: [],
    mx: 0,
    submit: function(data) {

        /* reiniciar ttime */
        cliente.ttime = 0;

        /* para calcular tiempo */
        cliente.lag = $.now();

        /* no ejecucion */
        var x = this.mx;

        /* peticion */
        var a = 'a' + x;

        /* this */
        var self = this;

        // Registro y recuperación pueden esperar a un servidor SMTP lento;
        // no recortar su tiempo respecto al comportamiento anterior.
        var esperaCorreo = /(?:^|[\r\n&])act=(?:signup|rpass|rcode)(?:&|[\r\n]|$)/.test(data.data || '');

        /* ajax */
        this.exe[a] = $.ajax({
            url: xc_endpoint('gateway'),
            data: data,
            type: 'post',
            dataType: 'json',
            cache: false,
            // Antes de entrar aún no hay latido que detecte una petición
            // colgada. No limitar el correo ni el long-poll de la sala.
            timeout: (typeof start !== 'undefined' && start === 0 && !esperaCorreo) ? 15000 : 0,
            success: function(j) {
                if (data.mx!=null) cmd.refresh(data.mx);
                
                self.remove(x);

                self.calculate(($.now()-cliente.lag)/1500);

                /* no ahy error */
                cliente.error = 0;
                $('#xconect').html("On");
		        $('.user-list').css('opacity','');
	            $('#user-list').prop('disabled',false);
	            $('#view_user_list').prop('disabled',false);

                /* reiniciar time */
                cliente.time = 0;

                // Si el usuario ya salió, una respuesta en vuelo de la sesión
                // anterior no debe restaurar su cursor. La respuesta de un
                // login sí trae el cursor de la sesión recién autenticada.
                var entered = Array.isArray(j.exe) && j.exe.some(function (action) {
                    return typeof action === 'string' && action.indexOf('signin|') === 0;
                });
                if (j.svr != null && (typeof start === 'undefined' || start !== 0 || entered)) {
                    cliente.server = j.svr;
                }
                
                if (j.act) {
                    for (var ac in j.act) {
                        eval('var ob='+ac);
                        $.extend(ob,j.act[ac]);
                    } 
                }   

                if (j.files) {
                    for (var file in j.files) {
                        addfile(file,j.files[file]);
                    }
                } 

                if (evaluate.runnow==false) {
                    evaluate.rum(j.exe);
                }else{
                    evaluate.runlater(j.exe);
                }

                /* Antes de entrar no hay latido: si se pulsó «Entrar» mientras
                   llegaba start/bwords, envía ahora lo que quedó en cola. */
                if (typeof start !== 'undefined' && start === 0 && cliente.out === false) {
                    for (var pending = cmd.cur; pending < cmd.mx; pending++) {
                        if (cmd.comando['cm' + pending] != null) {
                            cmd.send();
                            break;
                        }
                    }
                }
            },
            error : function (e) {
                /* 404 en /gateway: probablemente el .htaccess no se aplica.
                   Se cambia a index.php/<ruta> y se reintenta una sola vez. */
                if (e.status === 404 && XC_ROUTE_MODE === 'pretty') {
                    XC_ROUTE_MODE = 'fallback';
                    self.remove(x);
                    cliente.out = false;
                    return cmd.send();
                }

                cliente.error++;
                self.remove(x);
                $('#xconect').html("Off");
		        $('.user-list').css('opacity','.5');
		        $('#user-list').prop('disabled',true);
	            $('#view_user_list').prop('disabled',true);
            }
        });
        this.mx++;
        return this.exe[ajax];
    },
    remove: function(w) {
        var e = this.exe['a'+w];
        if (w + 1 == this.mx) {
            /* restablecer a falso envio */
            cliente.out = false; 
            /* reiniciar ttime */
            cliente.ttime = 0;
        }
        while (e!=null) {
            e.abort();
            delete(this.exe["a"+w]);
            w--;
            e=this.exe['a'+w];
        }
    },
    calculate: function(w) {
        var pt=w.toString().split("\.");
        pt[1]=pt[1]||'000';
        pt[1]=pt[1].substr(0,3);
        var add='';
        var l=pt[1].length;
        if (l==1) add='00';
        else if (l==2) add='0';
        return $('.xlag').html(pt[0]+'.'+pt[1]+add);
    }
};

var evaluate = {
    runnow  : false,
    torun   : [],
    runlater: function(w) {
        if (this.runnow==false) {
            this.rum(w);
        }else{
            var self = this;    
            setTimeout(function(){
                self.runlater(w);
            },500);
        }
    },
    rum: function(w) {
        this.runnow=true;
        for(var t in w){
            var it=w[t].split("\|");
            var fn=it.shift();
            var namef=fn+this.param(it);
            this.torun.push(namef);
        }
        this.exetorun();
    },
    exetorun: function(w) {
        var ex=null;
        if (ex=this.torun.shift()){
            try {
                eval(ex);
            } catch(e) {
                console.log(e);
            }
            var self=this;
            if (ex.indexOf('write_msg')!=-1){
                setTimeout(function(){ 
                    self.exetorun();
                },Math.random()*100+200);
            } else self.exetorun();
        } else {
            this.runnow=false;  
        }   
    },
    param: function(w) {
        var ret=''; 
        for(var t in w) ret+=((ret=='')?'':',')+'"'+this.addslashes(w[t])+'"';
        return '('+ret+')';       
    },
    addslashes: function(str) {
        return (str + '').replace(/[\\"']/g, '\\$&').replace(/\u0000/g, '\\0');
    }
};
