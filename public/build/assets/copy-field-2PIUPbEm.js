import{r,j as e}from"./app-CDyeiXNh.js";import{a as c,B as n}from"./app-logo-BPnIYa0g.js";import{C as p}from"./index-Bxr8Gyh0.js";/**
 * @license lucide-react v0.475.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */const d=[["rect",{width:"14",height:"14",x:"8",y:"8",rx:"2",ry:"2",key:"17jyea"}],["path",{d:"M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2",key:"zix9uf"}]],m=c("Copy",d);function y({label:t,value:s}){const[o,i]=r.useState(!1),a=async()=>{await navigator.clipboard.writeText(s),i(!0),setTimeout(()=>i(!1),2e3)};return e.jsxs("div",{children:[e.jsx("p",{className:"text-muted-foreground text-sm",children:t}),e.jsxs("div",{className:"mt-1 flex items-center gap-3",children:[e.jsx("p",{className:"min-w-0 flex-1 font-medium break-all",children:s}),e.jsxs(n,{type:"button",variant:"outline",size:"sm",onClick:a,"aria-label":`Copy ${t.toLowerCase()}`,children:[o?e.jsx(p,{}):e.jsx(m,{}),o?"Copied":"Copy"]})]})]})}export{y as C};
